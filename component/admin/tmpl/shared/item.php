<?php

declare(strict_types=1);

use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') || die;
?>
<?php if ((int) $this->item->state === 1 && (int) $this->item->effective_state === 0) : ?>
    <p class="alert alert-warning"><?php echo Text::_('COM_CSC_INHERITED_UNPUBLISHED_HINT'); ?></p>
<?php endif; ?>
<?php foreach ($this->form->getFieldsets() as $fieldset) : ?>
    <section class="card mb-3">
        <h2 class="card-header h5"><?php echo Text::_($fieldset->label); ?></h2>
        <dl class="card-body row mb-0">
            <?php foreach ($this->form->getFieldset($fieldset->name) as $field) : ?>
                <?php
                $value = $field->fieldname === 'translations' ? $this->item->translations : $field->value;
                if ($field->fieldname === 'state') {
                    $value = Text::_((int) $value === 1 ? 'JPUBLISHED' : 'JUNPUBLISHED');
                } elseif ($field->fieldname === 'featured') {
                    $value = Text::_((int) $value === 1 ? 'JFEATURED' : 'JUNFEATURED');
                }
                ?>
                <dt class="col-md-4"><?php echo $field->title; ?></dt>
                <dd class="col-md-8 text-break">
                    <?php if ($value !== null && $value !== '') : ?>
                        <?php if ($field->fieldname === 'translations') : ?>
                            <details>
                                <summary><?php echo Text::_('COM_CSC_SHOW_SOURCE_VALUE'); ?></summary>
                                <pre class="mt-2 text-wrap" dir="ltr"><?php
                                    $json = json_decode((string) $value);
                                    echo $this->escape($json === null ? (string) $value
                                        : json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                                ?></pre>
                            </details>
                        <?php elseif (in_array($field->fieldname, ['wikiDataId', 'timezones'], true)) : ?>
                            <?php echo $field->input; ?>
                        <?php elseif (in_array('csc-ltr', explode(' ', (string) $field->class), true)) : ?>
                            <bdi dir="ltr"><?php echo $this->escape((string) $value); ?></bdi>
                        <?php else : ?>
                            <?php echo $this->escape((string) $value); ?>
                        <?php endif; ?>
                    <?php else : ?>
                        <span class="text-body-secondary">&ndash;</span>
                    <?php endif; ?>
                    <?php if ($field->fieldname === 'longitude') : ?>
                        <?php echo LayoutHelper::render('map-link', [
                            'latitude' => $this->item->latitude,
                            'longitude' => $value,
                        ], __DIR__); ?>
                    <?php endif; ?>
                </dd>
            <?php endforeach; ?>
        </dl>
    </section>
<?php endforeach; ?>
<?php if ($this->getName() === 'county') : ?>
    <?php $members = $this->getModel()->getMemberStates($this->item); ?>
    <section class="card mb-3">
        <h2 class="card-header h5"><?php echo Text::_('COM_CSC_RELATED_STATES'); ?></h2>
        <?php if ($members === []) : ?>
            <p class="card-body mb-0"><?php echo Text::_('COM_CSC_NO_RELATED_STATES'); ?></p>
        <?php else : ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($members as $member) : ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="<?php echo Route::_('index.php?option=com_csc&view=state&id=' . (int) $member->id); ?>">
                            <?php echo $this->escape($member->name); ?>
                        </a>
                        <span class="text-body-secondary">
                            <?php echo Text::_((int) $member->effective_state === 1 ? 'JPUBLISHED' : 'JUNPUBLISHED'); ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>
