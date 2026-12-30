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

For a standalone Joomla form, register the location field and rule on the fieldset.

```xml
<fieldset name="location"
    addfieldprefix="Gptforjoomla\Component\Csc\Administrator\Field"
    addruleprefix="Gptforjoomla\Component\Csc\Administrator\Rule">
    <field name="location" type="csclocation" label="Location" filter="raw" validate="csclocation" />
</fieldset>
```

The **Featured** stars and bulk actions in the Countries, States and Cities lists record a local setting. Enable **Featured countries first**, **Featured states and provinces first** or **Featured cities first** on a CSC custom field to put featured choices at the top. Each group is sorted by name and normal publication rules apply. Standalone forms can use the corresponding attributes `featured_countries_first="1"`, `featured_states_first="1"` and `featured_cities_first="1"`.

A field with one visible picker stores a single identifier. A field with multiple visible pickers stores one JSON value. A standalone country, state, and city field uses zero for a missing state or city. Add `required="true"` to require a country in a standalone field with a country picker. The hierarchy is validated on submission.

### Configure the Joomla custom field

Select the levels to display using one group of checkboxes: region, subregion, country, state and city. A subregion includes the region picker. A state or city includes the country picker. When both regional and country pickers are displayed, the selection filters the countries. The default displays country, state and city. If the state picker is hidden, the city picker searches the whole country and still stores the selected city's source state ID where available.

Pickers are searchable. Choose a reference name, local name, both names, or the translation in the current Joomla language. It uses the administrator language in the backend and the active site language in the frontend. A missing locale and base-language translation falls back to the reference name. City lookup returns up to 100 matches per search.

Region and subregion selections store source IDs under the JSON keys region and subregion. The component service offers getRegions(), getSubregions($region) and resolveRegion($region, $subregion) for other extensions. For standalone forms, the pickers attribute takes a comma-separated list such as region,subregion,country,city. The name_display attribute takes name, native, name_native or translation.

Choose an ISO alpha-2 code, ISO alpha-3 code, three-digit ISO numeric code or CSC ID for the stored country identifier. The default continues to store values such as `{"country":"IR","state":3908,"city":134631}`. In JSON, a country ID is a number and a numeric ISO code is a string so that leading zeros survive. Country-only fields store the identifier in the selected country format. Choose that format before collecting values because it determines how a stored country identifier is interpreted. JSON values carry enough information to identify their country format.

To link separate CSC custom fields, set **Parent location field** to a CSC field in the same form that selects an earlier geographic level. For example, create a country-only field and a second field with **State or province** and **City**. Set the country field as the second field's parent. The first field can store `IR`. The second stores only its own values, for example `{"state":3908,"city":134631}`. Linked fields clear their selections when the parent changes, and Joomla validates the submitted values together.

Enable **Allow manual city entry** to let users add a name directly from the city search when their city is missing. A catalogue selection still stores the numeric source ID. A manually entered city uses `{"city":{"text":"Example City"}}` in a grouped value, alongside any other selected levels. A city-only field stores `text:Example City`. Integrations can use `LocationValue::readManualCity($value)` to read the name from either format. Manual names belong to the saved field value. Changing its country or state clears the selected city.

A Joomla extension can use `getLocations()->countryIdentifiers($value, $format)` to read all identifiers for a country. Accepted formats are `iso2`, `iso3`, `numeric_code` and `id`. Use `getLocations()->readValue($value, $scalarFormat)` to normalize a stored field value to the two-letter country code with the state and city IDs. Omit the second argument for JSON. Use `resolve($country, $state, $city)` to look up the labels and verify that the location is available.

## Build and legacy releases

Run `php build.php dist` with PHP's ZIP extension enabled. The installation ZIP contains the schema and component files. Import the geographic snapshot separately.

[Version 3.0.0](https://github.com/gptforjoomla/csc/releases/tag/v3.0.0) is the original miniJOOMLA release for Joomla 3. See LICENSE.txt and DATA-NOTICE.md for the software license and dataset attribution.
