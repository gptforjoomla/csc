<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Model;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Gptforjoomla\Component\Csc\Administrator\Service\GeographicTypes;
use Gptforjoomla\Component\Csc\Administrator\Service\Overrides;
use Gptforjoomla\Component\Csc\Administrator\Table\CatalogueTable;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;

\defined('_JEXEC') || die;

abstract class CatalogueItemModel extends AdminModel
{
    protected const KIND = '';

    public function getTable($name = '', $prefix = '', $options = []): CatalogueTable
    {
        return new CatalogueTable($this->getDatabase(), static::KIND);
    }

    public function getItem($pk = null): object
    {
        $id = (int) ($pk ?? $this->getState($this->getName() . '.id'));
        $item = Datasets::detail($this->getDatabase(), static::KIND, $id);

        if (!$item) {
            throw new \RuntimeException(Text::_('JERROR_LAYOUT_PAGE_NOT_FOUND'), 404);
        }

        return $item;
    }

    public function getForm($data = [], $loadData = true)
    {
        $name = $this->getName();
        $form = $this->loadForm('com_csc.' . $name, $name, ['control' => 'jform', 'load_data' => $loadData]);
        if (!$form) {
            return false;
        }

        $pattern = $form->getValue('postal_code_regex');
        if (is_string($pattern) && strpbrk($pattern, "\r\n") !== false) {
            // A text input strips line breaks from patterns saved with the previous form.
            $form->setFieldAttribute('postal_code_regex', 'type', 'textarea');
            $form->setFieldAttribute('postal_code_regex', 'rows', '3');
        }

        $user = Factory::getApplication()->getIdentity();
        if (!$user->authorise('core.edit.state', 'com_csc')) {
            foreach (array_keys(Overrides::FLAG_DEFAULTS) as $field) {
                if ($form->getField($field)) {
                    $form->setFieldAttribute($field, 'disabled', 'true');
                    $form->setFieldAttribute($field, 'filter', 'unset');
                }
            }
        }
        if (!$user->authorise('core.edit', 'com_csc')) {
            foreach (array_keys(Datasets::FIELDS[static::KIND]) as $field) {
                if ($field !== 'id' && $form->getField($field)) {
                    $form->setFieldAttribute($field, 'readonly', 'true');
                    $form->setFieldAttribute($field, 'required', 'false');
                    $form->setFieldAttribute($field, 'filter', 'unset');
                    if ($field === 'translations') {
                        $form->setFieldAttribute($field, 'validate', '');
                    }
                }
            }
        }

        return $form;
    }

    protected function loadFormData(): object
    {
        $app = Factory::getApplication();
        $data = $app->getUserState('com_csc.edit.' . $this->getName() . '.data', []);
        if ($data && isset(Datasets::FIELDS[static::KIND]['type'])) {
            // Recover read-only country fields removed by form filtering after a failed save.
            $item = $this->getItem();
            $data['country_id'] = $item->country_id;
            $data['country_code'] = $item->country_code;
            $submitted = $data['type'] ?? $item->type;

            if ($submitted !== '' && $submitted !== $item->type && !in_array(
                $submitted,
                GeographicTypes::values($this->getDatabase(), static::KIND, (int) $item->country_id, (string) $item->country_code),
                true
            )) {
                // A failed submission must not appear as a saved legacy option.
                $submitted = $item->type;
            }
            $data['type'] = $submitted;
        }

        $data = (object) ($data ?: $this->getItem());
        $this->preprocessData('com_csc.' . $this->getName(), $data);

        return $data;
    }

    /** @return list<string> Editable fields that have a stored local value. */
    public function getLocalFields(): array
    {
        $user = Factory::getApplication()->getIdentity();
        $available = $user->authorise('core.edit', 'com_csc') ? Datasets::EDITABLE[static::KIND] : [];
        if ($user->authorise('core.edit.state', 'com_csc')) {
            $available[] = 'state';
            if (Overrides::supports(static::KIND, 'featured')) {
                $available[] = 'featured';
            }
        }

        $values = (new Overrides($this->getDatabase()))->values(static::KIND, (int) $this->getState($this->getName() . '.id'));
        return array_values(array_intersect($available, array_keys($values)));
    }

    /**
     * Update the local publication settings for the requested records.
     *
     * @param array $ids Record identifiers submitted by the list form.
     * @param bool $published The new local publication state.
     * @return int Number of selected records that exist in the source catalogue.
     */
    public function setPublication(array $ids, bool $published): int
    {
        $count = (new Overrides($this->getDatabase()))->setPublication(
            static::KIND,
            $ids,
            $published,
            (int) $this->getCurrentUser()->id
        );
        $this->cleanCache();

        return $count;
    }

    /**
     * Update the featured flag of the selected records and clear cached views.
     *
     * @param array $ids Record identifiers submitted by the list form.
     * @param bool $featured Whether to mark the records as featured.
     * @return int Number of selected records that exist in the source catalogue.
     */
    public function setFeatured(array $ids, bool $featured): int
    {
        $count = (new Overrides($this->getDatabase()))->setFeatured(
            static::KIND,
            $ids,
            $featured,
            (int) $this->getCurrentUser()->id
        );
        $this->cleanCache();

        return $count;
    }

    public function save($data): bool
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        $id = (int) ($data['id'] ?? 0);
        if ($id < 1 || (!$user->authorise('core.edit', 'com_csc') && !$user->authorise('core.edit.state', 'com_csc'))) {
            $this->setError(Text::_('JERROR_ALERTNOAUTHOR'));
            return false;
        }

        try {
            (new Overrides($this->getDatabase()))->save(
                static::KIND,
                $id,
                $data,
                $app->getInput()->post->get('csc_reset', [], 'array'),
                (int) $user->id,
                $user->authorise('core.edit', 'com_csc'),
                $user->authorise('core.edit.state', 'com_csc')
            );
        } catch (\Exception $error) {
            $this->setError($error->getMessage());
            return false;
        }

        $this->setState($this->getName() . '.id', $id);
        $this->cleanCache();

        return true;
    }
}
