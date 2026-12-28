# Countries, States and Cities for Joomla

CSC provides a database-backed catalogue of countries, states and cities for Joomla. The installation package includes the administrator component and a custom field plugin.

## Install or upgrade on Joomla 6

CSC 6.0.0 requires Joomla 6.0 or later, PHP 8.3 or later and a MySQL or MariaDB database supported by Joomla.

1. Install `pkg_csc-6.0.0.zip` through Joomla's extension installer.
2. Open **Components → Countries, States and Cities** to search and manage the catalogue.
3. If this is a fresh installation, import the three geographic files. The Joomla 6 package starts with empty tables.
4. To use the custom field, enable **Fields – Countries, States and Cities** in **System → Manage → Plugins**. Then choose **Country, State and City** when adding a custom field to a supported content type.

For an existing CSC 3.0.0 site, back up the CSC tables and upgrade the site to Joomla 6 before installing the new package over the existing component. The component retains the `#__csc_countries`, `#__csc_states` and `#__csc_cities` table names and existing data. The 3.0.0 uninstaller drops these tables. Uninstalling version 6 keeps the catalogue tables.

## Import a data release

Download the countries, states and cities CSV or CSV.GZ files from the same [Countries States Cities Database release](https://github.com/dr5hn/countries-states-cities-database/releases). When an export release carries only the city asset, get `countries.csv` and `states.csv` from the `csv/` directory in the matching source tag. Upload all three together from the CSC administrator page. Record the upstream tag and retain its attribution notices.

The importer adds new IDs and updates existing labels and coordinates covered by the CSV schema. It keeps existing records and publication states. It rejects a batch that reuses the same ID for a different parent or remaps a country code to another ID. Some upstream releases move IDs between administrative areas. For those releases, compare the upstream migration files with the IDs your site uses before attempting an import. PHP's upload size, memory and execution limits apply.

## Integrate with a Joomla extension

```php
use Joomla\CMS\Factory;

$locations = Factory::getApplication()->bootComponent('com_csc')->getLocations();
$countries = $locations->getCountries();       // Country labels by ISO alpha-2 code.
$states = $locations->getStates('IR');         // State labels by upstream ID.
$cities = $locations->getCities(3945);         // City labels by upstream ID.
$directCities = $locations->getCitiesForCountry('IR');
$labels = $locations->resolve('IR', 3945, 135129); // Returns null for a mismatched selection.
```

In a Joomla form XML file, register the field and its rule on the fieldset.

```xml
<fieldset name="location"
    addfieldprefix="Gptforjoomla\Component\Csc\Administrator\Field"
    addruleprefix="Gptforjoomla\Component\Csc\Administrator\Rule">
    <field name="location" type="csclocation" label="Location" filter="raw" validate="csclocation" />
</fieldset>
```

The field stores one JSON string containing the country code and numeric identifiers. A missing state or city is represented by zero. Joomla validates the hierarchy on submission. Add `required="true"` to require at least a country. The country, state and city selections are otherwise optional.

```json
{"country":"IR","state":3945,"city":135129}
```

## Build the installer

From the project directory, run `php build.php dist` with PHP's ZIP extension enabled.

## Joomla 3 legacy release

[Version 3.0.0](https://github.com/gptforjoomla/csc/releases/tag/v3.0.0) is the original miniJOOMLA release for Joomla 3. Its installable ZIP includes a geographical data snapshot. Its original installer rebuilds the three CSC tables, and its uninstaller drops them. Back up these tables before reinstalling or removing this release on a site with existing CSC data.

CSC is licensed under the GNU GPL version 2 or later. See LICENSE.txt and DATA-NOTICE.md for the software license and dataset attribution.
