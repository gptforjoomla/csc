# Countries, States and Cities for Joomla

CSC includes the complete Countries States Cities Database catalogue and a native location custom field for Joomla.

## Install on Joomla 6

CSC 6.3 requires Joomla 6.0 or later, PHP 8.3 or later and MySQL or MariaDB as supported by Joomla.

1. Install the package through the Joomla extension installer.
2. Open **Components → Countries, States and Cities → Import geographic data** to populate a new catalogue.
3. Enable **Fields – Countries, States and Cities** in **System → Manage → Plugins** to add the location custom field to supported content types.

## Import the reference data

CSC installs and enables the **CSC geographic import** task in Joomla Scheduled Tasks. The task is scheduled when you queue an import and its next run is cleared once the queue is empty. If the site already runs Scheduled Tasks through CLI cron, the same cron runs CSC. Otherwise, add one server cron to run the following command every minute with PHP 8.3 or later and the Joomla web process's filesystem access.

    php /path/to/joomla/cli/joomla.php scheduler:run --all

The task runs only from the command line so a full import can finish outside the hosting web request limit. If the host has an older cron dedicated to CSC, replace that cron with the shared Joomla command above when upgrading. For imports from GitHub, the CLI needs PHP cURL and HTTPS access to GitHub and its release asset CDN.

### Full import

The full MySQL export contains regions, subregions, countries, states and provinces, counties, county-to-state links, cities, and postal codes. It includes the source record IDs, names, translations, codes, and geographic relationships.

- Select **Import from GitHub** to queue the official MySQL asset named `sql-world.sql.gz` from the latest published release.
- For a manual upload, open the **Assets** section of an [official Countries States Cities Database release](https://github.com/dr5hn/countries-states-cities-database/releases). Download `sql-world.sql.gz`, select it in **Full world database**, and click **Queue uploaded file**. CSC accepts the compressed file directly. A complete uncompressed MySQL dump can also be uploaded manually. Uploads are subject to PHP and web server limits.

The import page shows the installed data version and compares it with the release marked latest on GitHub. GitHub imports record the release tag automatically. For a manual upload, enter the release tag if known, such as `v6.6.0-export.2`. The installed version changes only when the full import succeeds.

The worker validates the complete MySQL export, including the dump footer, gzip integrity, and references, before replacing the eight reference tables. Rows absent from the source export are removed. A failed import keeps the previous snapshot. Local changes are stored separately. The import page shows the download percentage, the number of staged rows, and the current phase.

Keep the upstream release tag and source notices for attribution.

## Edit local values

The administration menu lists regions, subregions, countries, states, counties, cities, and postcodes in geographic order. County details show state memberships. Postal code search uses a code prefix and supports country, state, and city filters.

The administrator lists and forms display local values where configured. The Local Changes screen shows the reference value, current local value, user, and time for each change. Select a record name to open its edit form when you have edit access. The forms group fields by subject in Joomla tabs. Use **Toggle Inline Help** for field descriptions. Use the status icon or the **Actions** menu to publish or unpublish records from the list. Select fields in **Restore reference values** and save to remove their local changes. IDs, relationship columns, and geographic codes are managed by the source.

The reference tables mirror the columns in the MySQL world export. `#__csc_overrides` stores each local value by dataset, record key, and field, with the editing user and timestamp. Joomla publication status is stored as a local override with the field name `state`. The normal value is published. An unpublished geographic parent hides its descendants in site lookups without changing their individual settings. A multi-state county is available when at least one linked state is available. Imports preserve local edits and publication settings.

## Upgrade and integrate

Back up existing CSC tables before installing over an earlier version. The migration keeps the original table names and IDs, restores fields that earlier schemas derived from relations, and moves local publication status into the override table. It copies current record values because older CSC versions did not track which values were manually edited. A subsequent source import refreshes those reference values.

Direct SQL consumers read the source data. Use the component service to see the local display names or the local publication status. The SQL catalogue again includes source fields such as `states.country_code` and `cities.state_code`.

```php
use Joomla\CMS\Factory;

$locations = Factory::getApplication()->bootComponent('com_csc')->getLocations();
$countries = $locations->getCountries();
$states = $locations->getStates('IR');
$cities = $locations->getCities(3945);
$directCities = $locations->getCitiesForCountry('IR');
$labels = $locations->resolve('IR', 3945, 135129);
$record = $locations->getRecord('countries', 103);
$available = $locations->isPublished('countries', 103);
$membership = $locations->getRecord('county_states', ['county_id' => 123, 'state_id' => 456]);
```

### Use CSC in a Joomla XML form

Register the location field and rule on the fieldset of your Joomla form.

```xml
<fieldset name="location"
    addfieldprefix="Gptforjoomla\Component\Csc\Administrator\Field"
    addruleprefix="Gptforjoomla\Component\Csc\Administrator\Rule">
    <field name="location" type="csclocation" label="Location" filter="raw" validate="csclocation" />
</fieldset>
```

For three separate fields, assign a unique positive `csc_field_id` to each CSC field and point `parent_field` to its parent. Keep linked fields in the same Joomla form group. These identifiers are local to the XML form. The following example uses CSC 6.3.13 or later and returns an ISO alpha-2 country code plus separate province and city source IDs.

```xml
<fieldset name="location"
    addfieldprefix="Gptforjoomla\Component\Csc\Administrator\Field"
    addruleprefix="Gptforjoomla\Component\Csc\Administrator\Rule">
    <field name="country_code" type="csclocation" label="Country"
        csc_field_id="1" pickers="country" country_format="iso2"
        filter="raw" validate="csclocation" required="true" />
    <field name="state_id" type="csclocation" label="State or province"
        csc_field_id="2" parent_field="1" pickers="state"
        filter="raw" validate="csclocation" required="true" />
    <field name="city_id" type="csclocation" label="City"
        csc_field_id="3" parent_field="2" pickers="city" allow_manual_city="0"
        filter="raw" validate="csclocation" required="true" />
</fieldset>
```

Use Joomla's normal form processing to validate the three submitted values together. The consuming extension saves each value in its own records or passes it to its API. Form values arrive as strings, so cast the state and city IDs after validation if your API expects integers. Install and populate the CSC component on the same Joomla site before rendering these fields. The Joomla custom fields plugin is needed when using the Custom Fields manager.

#### XML field options

| Attribute | Allowed values and effect | Default |
| --- | --- | --- |
| `pickers` | A comma-separated list from `region`, `subregion`, `country`, `state`, `city`. For example, `pickers="region,subregion,country"` or `pickers="state,city"`. Use commas without spaces. | `country,state,city` |
| `csc_field_id` | A unique positive integer within the form, such as `1`. Assign an ID to each field in a dependency chain. | Omit for a standalone field. |
| `parent_field` | The earlier field’s `csc_field_id` in the same Joomla form group. Use `0` or omit the attribute for an independent field. | `0` |
| `country_format` | `iso2` (such as `IR`), `iso3` (`IRN`), `numeric_code` (three digits, such as `004`) or `id` (the numeric CSC record ID). Applies when the field includes a country picker. | `iso2` |
| `name_display` | `name` displays the reference name, `native` uses the local name when available, `name_native` displays both when they differ, and `translation` uses the active Joomla language. Missing translations fall back to the reference name. | `native` |
| `allow_manual_city` | `0` limits the city picker to catalogue entries. `1` also lets users enter a city name through the search box. Applies when the field includes a city picker. | `0` |
| `featured_countries_first` | `0` uses the normal order. `1` lists featured countries first. | `0` |
| `featured_states_first` | `0` uses the normal order. `1` lists featured states or provinces first. | `0` |
| `featured_cities_first` | `0` uses the normal order. `1` lists featured cities first. | `0` |
| `required` | Use `true` to require the first picker in a linked field. On a standalone field, this requires its country or region picker when present. | Optional. |

CSC adds a country picker for state or city if the field has no country ancestor. It adds a region picker for subregion if the field has no region ancestor. Link fields in geographic order (`region` → `subregion` → `country` → `state` → `city`) and include each level in the chain only once. If a city has a country in its scope and no state picker in the chain, the city search covers the whole country.

Use `type="csclocation"`, `filter="raw"` and `validate="csclocation"` in the form. `name` is the submitted Joomla field name. Set `label` and `description` to your extension’s language keys to localize the surrounding form.

One visible picker submits a scalar value. A field with several visible pickers submits JSON. For example, a country-only field can submit `IR`, and a separate dependent field with state and city can submit `{"state":3908,"city":134631}`. Only that dependent field’s own choices appear in its value. Keep `numeric_code` values as strings to preserve leading zeros. Standalone fields with country, state and city represent an unselected state or city with `0`.

### Configure the Joomla custom field

The **Featured** stars and bulk actions in the Countries, States and Cities lists record a local setting. Enable **Featured countries first**, **Featured states and provinces first** or **Featured cities first** on a CSC custom field to put featured choices at the top. Each group is sorted by name and normal publication rules apply.

Select the levels to display using one group of checkboxes: region, subregion, country, state and city. A subregion includes the region picker. A state or city includes the country picker. When both regional and country pickers are displayed, the selection filters the countries. The default displays country, state and city. When a standalone field omits the state picker, the city picker searches the whole country and can store the selected city’s source state ID.

Pickers are searchable. Choose a reference name, local name, both names, or the translation in the current Joomla language. It uses the administrator language in the backend and the active site language in the frontend. A missing locale and base-language translation falls back to the reference name. City lookup returns up to 100 matches per search.

Geographic selections use the keys `region`, `subregion`, `country`, `state` and `city` in grouped JSON values. The component service offers `getRegions()`, `getSubregions($region)` and `resolveRegion($region, $subregion)` for other extensions.

Choose an ISO alpha-2 code, ISO alpha-3 code, three-digit ISO numeric code or CSC ID for the stored country identifier. The default continues to store values such as `{"country":"IR","state":3908,"city":134631}`. In JSON, a country ID is a number and a numeric ISO code is a string so that leading zeros survive. Country-only fields store the identifier in the selected country format. Choose that format before collecting values because it determines how a stored country identifier is interpreted. JSON values carry enough information to identify their country format.

To link separate CSC custom fields, set **Parent location field** to a CSC field in the same form that selects an earlier geographic level. For example, create a country-only field and a second field with **State or province** and **City**. Set the country field as the second field's parent. The first field can store `IR`. The second stores only its own values, for example `{"state":3908,"city":134631}`. Linked fields clear their selections when the parent changes, and Joomla validates the submitted values together.

Enable **Allow manual city entry** to let users add a name directly from the city search when their city is missing. A catalogue selection still stores the numeric source ID. A manually entered city uses `{"city":{"text":"Example City"}}` in a grouped value, alongside any other selected levels. A city-only field stores `Example City` as plain text, or `text:1770` for a name made up entirely of digits. Names beginning with a reserved value prefix also retain a tag so they can be read unambiguously. Integrations can read a city-only name with `LocationValue::readManualCity($value, true)`, or omit the second argument for grouped values. Manual names belong to the saved field value. Changing its country or state clears the selected city.

A Joomla extension can use `getLocations()->countryIdentifiers($value, $format)` to read all identifiers for a country. Accepted formats are `iso2`, `iso3`, `numeric_code` and `id`. Use `getLocations()->readValue($value, $scalarFormat)` to normalize a stored field value to the two-letter country code with the state and city IDs. Omit the second argument for JSON. Use `resolve($country, $state, $city)` to look up the labels and verify that the location is available.

## Build and legacy releases

Run `php build.php dist` with PHP's ZIP extension enabled. The installation ZIP contains the schema and component files. Import the geographic snapshot separately.

[Version 3.0.0](https://github.com/gptforjoomla/csc/releases/tag/v3.0.0) is the original miniJOOMLA release for Joomla 3. See LICENSE.txt and DATA-NOTICE.md for the software license and dataset attribution.
