const initialized = new WeakSet();

function initialize(element) {
    if (initialized.has(element) || !window.Choices) {
        return;
    }
    initialized.add(element);

    const levels = ['region', 'subregion', 'country', 'state', 'city'];
    const selects = Object.fromEntries(levels.map((level) => [level, element.querySelector('[data-csc-' + level + ']')]));
    const { region, subregion, country, state, city } = selects;
    const field = element.querySelector('[data-csc-value]');
    const status = element.querySelector('[data-csc-status]');
    const parentId = Number(element.dataset.parentId);
    const parent = parentId ? element.closest('form')?.querySelector('[data-csc-field-id="' + parentId + '"]') : null;
    const scopedState = Boolean(state) || element.dataset.parentState === '1';
    const allowManualCity = element.dataset.allowManualCity === '1';
    const cityTextPrefix = element.dataset.cityTextPrefix;
    const manualCityName = (value) => cityTextPrefix && value?.startsWith(cityTextPrefix)
        ? value.slice(cityTextPrefix.length) : '';
    const cityValue = () => {
        const name = manualCityName(city?.value);
        return name ? { text: name } : Number(city?.value ?? 0);
    };
    const cityStorageValue = () => {
        const name = manualCityName(city?.value);
        return name && !/^\p{Nd}+$/u.test(name) && !name.startsWith(cityTextPrefix) && !name.startsWith('{')
            ? name : city?.value;
    };
    let inherited = JSON.parse(element.dataset.cscInherited);
    const currentRegion = () => region?.value || inherited.region || '';
    const currentSubregion = () => subregion?.value || inherited.subregion || '';
    const currentCountry = () => country?.value || inherited.country || '';
    const currentState = () => state?.value || inherited.state || 0;
    const hasScope = () => !parentId || levels.some((level) => inherited[level]);
    const countries = Array.from(country?.options ?? []).slice(1).map((option) => ({
        value: option.value,
        label: option.text,
        stored: option.dataset.store,
        region: Number(option.dataset.region),
        subregion: Number(option.dataset.subregion),
        customProperties: JSON.parse(option.dataset.customProperties ?? '{}'),
    }));
    const stores = new Map(countries.map((option) => [option.value, option.stored]));
    const cityStates = new Map(Array.from(city?.options ?? [], (option) => [option.value, Number(option.dataset.state ?? 0)]));
    const placeholders = new Map(levels.flatMap((level) => {
        const select = selects[level];
        return select ? [[select, select.options[0].text]] : [];
    }));
    const choices = new Map();
    const requests = new Map();
    let searchDelay;

    for (const select of placeholders.keys()) {
        choices.set(select, new window.Choices(select, {
            allowHTML: false,
            itemSelectText: '',
            searchPlaceholderValue: element.dataset.searchPlaceholder,
            noResultsText: element.dataset.noResults,
            noChoicesText: element.dataset.noResults,
            shouldSort: false,
            searchChoices: select !== city,
            searchFields: ['label', 'value', 'customProperties.name', 'customProperties.native'],
            searchResultLimit: 50,
            labelId: select.id + '-label',
            callbackOnCreateTemplates: select === city && allowManualCity ? () => ({
                choice(config, option, ...args) {
                    const name = manualCityName(option.value);
                    const row = name && !option.selected
                        ? { ...option, label: element.dataset.cityUseText.replace('%s', () => name) } : option;
                    return window.Choices.defaults.templates.choice(config, row, ...args);
                },
            }) : null,
        }));
    }

    function selectedValues() {
        const values = {};
        for (const [level, select] of Object.entries(selects)) {
            if (select?.value) {
                values[level] = select === city ? cityValue() : select === country ? select.value : Number(select.value);
            }
        }
        return values;
    }

    function sync(notify = true) {
        const selected = selectedValues();
        element.dataset.cscSelection = JSON.stringify({ ...inherited, ...selected });
        const stored = stores.get(country?.value);
        const value = {};
        if (region?.value) {
            value.region = Number(region.value);
            value.subregion = Number(subregion?.value ?? 0);
        }
        if (stored) {
            value.country = element.dataset.countryFormat === 'id' ? Number(stored) : stored;
            value.state = state ? Number(state.value) : (cityStates.get(city?.value) ?? 0);
            value.city = cityValue();
        }
        if (parentId) {
            if (selected.country) {
                selected.country = element.dataset.countryFormat === 'id' ? Number(stored) : stored;
            }
            field.value = !hasScope() || !Object.keys(selected).length ? ''
                : element.dataset.scalar === '1' ? String(cityStorageValue() || Object.values(selected)[0]) : JSON.stringify(selected);
        } else if (element.dataset.scalar === '1') {
            field.value = stored ?? String(Object.values(selected)[0] ?? '');
        } else {
            field.value = value.region || value.country ? JSON.stringify(value) : '';
        }
        if (notify) {
            field.dispatchEvent(new Event('input', { bubbles: true }));
            field.dispatchEvent(new Event('change', { bubbles: true }));
            element.dispatchEvent(new Event('csc:selection'));
        }
    }

    function cityOptions(rows, term) {
        const name = term.trim();
        if (!allowManualCity || !name || Array.from(name).length > Number(element.dataset.cityTextLength)
            || /[\p{Cc}\p{Zl}\p{Zp}<>]/u.test(name) || !/[^\p{Zs}\p{Cf}]/u.test(name)) {
            return rows;
        }

        const query = name.normalize().toLocaleLowerCase();
        if (rows.some((row) => row.text.normalize().toLocaleLowerCase() === query)) {
            return rows;
        }

        return [...rows, { value: cityTextPrefix + name, text: name, state: 0 }];
    }

    function replace(select, rows, { preserve = false, term = '', available = false } = {}) {
        if (!select) {
            return;
        }
        const selected = preserve ? select.value : '';
        const fallback = selected ? select.selectedOptions[0]?.text : '';
        const options = [{ value: '', label: placeholders.get(select), selected: !selected, placeholder: true }];
        const values = new Set();
        for (const row of rows) {
            const id = String(row.value);
            values.add(id);
            options.push({ value: id, label: row.label ?? row.text, selected: id === selected, customProperties: row.customProperties });
            if (select === city) {
                cityStates.set(id, Number(row.state));
            }
        }
        if (selected && !values.has(selected) && fallback) {
            options.push({ value: selected, label: fallback, selected: true });
        }
        const widget = choices.get(select);
        widget.setChoices(options, 'value', 'label', true, term === '', true);
        if (options.length > 1 || available) {
            widget.enable();
        } else {
            widget.disable();
        }
    }

    function filterCountries(preserve = false) {
        if (!country) {
            return;
        }
        const regionId = Number(currentRegion());
        const subregionId = Number(currentSubregion());
        const filtered = !hasScope() || (region && !regionId) ? [] : countries.filter((option) =>
            (!regionId || option.region === regionId) && (!subregionId || option.subregion === subregionId));
        replace(country, filtered, { preserve });
    }

    function clear(select) {
        if (select) {
            requests.get(select)?.abort();
            select.removeAttribute('aria-busy');
            replace(select, []);
        }
    }

    function clearCity() {
        clearTimeout(searchDelay);
        cityStates.clear();
        clear(city);
    }

    async function load(select, term = '') {
        const isSubregion = select === subregion;
        if (!select || !hasScope() || (isSubregion ? !currentRegion() : !currentCountry())) {
            return;
        }
        const isCity = select === city;
        const controller = new AbortController();
        requests.get(select)?.abort();
        requests.set(select, controller);

        const url = new URL(element.dataset.endpoint);
        url.searchParams.set('level', isSubregion ? 'subregions' : (isCity ? 'cities' : 'states'));
        if (isSubregion) {
            url.searchParams.set('region', currentRegion());
        } else {
            url.searchParams.set('country', currentCountry());
        }
        if (isCity) {
            url.searchParams.set('state', currentState());
            url.searchParams.set('whole_country', scopedState ? '0' : '1');
            url.searchParams.set('search', '1');
            url.searchParams.set('term', term);
        }

        select.setAttribute('aria-busy', 'true');
        status.textContent = '';
        try {
            const response = await fetch(url, { signal: controller.signal, credentials: 'same-origin' });
            const payload = await response.json();
            if (!response.ok || !payload.success || !Array.isArray(payload.data)) {
                throw new Error('CSC lookup failed.');
            }
            if (!controller.signal.aborted) {
                const rows = isCity ? cityOptions(payload.data, term) : payload.data;
                replace(select, rows, { preserve: isCity, term, available: isCity });
            }
        } catch {
            if (!controller.signal.aborted) {
                status.textContent = element.dataset.loadError;
                if (isCity && allowManualCity) {
                    replace(select, cityOptions([], term), { preserve: true, term, available: true });
                }
            }
        } finally {
            if (requests.get(select) === controller) {
                select.removeAttribute('aria-busy');
            }
        }
    }

    region?.addEventListener('change', () => {
        clear(subregion);
        clear(state);
        clearCity();
        filterCountries();
        sync();
        load(subregion);
    });

    subregion?.addEventListener('change', () => {
        clear(state);
        clearCity();
        filterCountries();
        sync();
    });

    country?.addEventListener('change', () => {
        clear(state);
        clearCity();
        sync();
        load(state);
        load(city);
    });

    state?.addEventListener('change', () => {
        clearCity();
        sync();
        load(city);
    });

    city?.addEventListener('change', () => sync());
    // The browser's input event also covers clearing the search and input-method composition.
    city?.closest('.choices')?.addEventListener('input', (event) => {
        if (!event.target.matches('.choices__input--cloned') || event.isComposing) {
            return;
        }
        clearTimeout(searchDelay);
        requests.get(city)?.abort();
        const term = event.target.value;
        searchDelay = setTimeout(() => load(city, term), 250);
    });
    function scopeChanged() {
        const next = JSON.parse(parent.dataset.cscSelection);
        if (levels.every((level) => String(next[level] || '') === String(inherited[level] || ''))) {
            return;
        }
        inherited = next;
        clear(subregion);
        clear(state);
        clearCity();
        filterCountries();
        status.textContent = hasScope() ? '' : element.dataset.parentUnavailable;
        sync();
        load(subregion);
        if (!country) {
            load(state);
            load(city);
        }
    }

    if (region || parentId) {
        filterCountries(true);
    }
    if (parent) {
        parent.addEventListener('csc:selection', scopeChanged);
        scopeChanged();
    }
    if ((parentId || element.dataset.scalar === '1' || manualCityName(city?.value))
        && field.value && hasScope() && Object.keys(selectedValues()).length) {
        // Normalize the stored value to this field's current pickers, even when the selection is unchanged.
        sync(false);
    }
}

function scan(root) {
    root.querySelectorAll('[data-csc-location]').forEach(initialize);
}

scan(document);
document.addEventListener('joomla:updated', () => scan(document));
document.addEventListener('subform-row-add', (event) => scan(event.detail?.row || document));
