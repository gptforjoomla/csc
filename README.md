# Countries, States and Cities for Joomla

CSC includes the complete Countries States Cities Database catalogue and a native location custom field for Joomla.

## Install on Joomla 6

CSC 6.3 requires Joomla 6.0 or later, PHP 8.3 or later and MySQL or MariaDB as supported by Joomla.

1. Install the package through the Joomla extension installer.
2. Open **Components → Countries, States and Cities → Import geographic data** to populate a new catalogue.
3. Enable **Fields – Countries, States and Cities** in **System → Manage → Plugins** to add the location custom field to supported content types.

## Import the reference data

Use the full MySQL `world.sql` or `world.sql.gz` export from an [upstream release](https://github.com/dr5hn/countries-states-cities-database/releases). Prefer the compressed file and allow its size in PHP's upload and post limits. The full import covers regions, subregions, countries, states, counties, county-state memberships, cities and postcodes. Uploaded SQL statements are treated as data. The importer accepts known scalar INSERT records, verifies their source schema and references, and merges the rows in a transaction.

The JSON and CSV import remains available for refreshing countries, states and cities. Upload files from the same upstream release. Fields omitted from those files keep their existing values. A complete world dump supplies the related counties and postcode records. Reference rows missing from an incoming release remain available by ID. The full import refreshes the county-state memberships of counties included in the release. Retain the upstream release tag and source notices for attribution.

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

The field stores one JSON value with the country code and upstream numeric IDs. It uses zero for a missing state or city. Add `required="true"` to require a country. The hierarchy is validated on submission.

## Build and legacy releases

Run `php build.php dist` with PHP's ZIP extension enabled. The installation ZIP contains the schema and component files. Import the geographic snapshot separately.

[Version 3.0.0](https://github.com/gptforjoomla/csc/releases/tag/v3.0.0) is the original miniJOOMLA release for Joomla 3. See LICENSE.txt and DATA-NOTICE.md for the software license and dataset attribution.
