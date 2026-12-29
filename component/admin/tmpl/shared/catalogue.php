<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Joomla\CMS\Button\FeaturedButton;
use Joomla\CMS\Button\PublishedButton;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') || die;

$kind = $this->getName();
$itemView = Datasets::ITEM[$kind];
$itemLink = $this->canEditItem ? 'task=' . $itemView . '.edit' : 'view=' . $itemView;
$publishedButton = new PublishedButton();
$featuredButton = in_array($kind, Datasets::FEATURED, true) ? new FeaturedButton() : null;
$order = $this->state->get('list.ordering');
$direction = $this->state->get('list.direction');
$secondary = match ($kind) {
    'regions', 'subregions' => null,
    'postcodes' => 'COM_CSC_LOCALITY_NAME',
    default => 'COM_CSC_NATIVE',
};
$columns = match ($kind) {
    'countries' => ['iso2' => 'COM_CSC_COUNTRY_CODE', 'capital' => 'COM_CSC_CAPITAL'],
    'subregions' => ['region_name' => 'COM_CSC_REGION'],
    'states' => ['country_name' => 'COM_CSC_COUNTRY', 'iso3166_2' => 'COM_CSC_ISO3166_2'],
    'cities', 'counties' => ['country_name' => 'COM_CSC_COUNTRY', 'state_name' => 'COM_CSC_STATE'],
    'postcodes' => ['country_name' => 'COM_CSC_COUNTRY', 'state_name' => 'COM_CSC_STATE', 'city_name' => 'COM_CSC_CITY'],
    default => [],
};
?>
<form action="<?php echo Route::_('index.php?option=com_csc&view=' . $kind); ?>" method="post" name="adminForm" id="adminForm">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

    <?php if (!$this->items) : ?>
        <p class="alert alert-info"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table itemList">
                <caption class="visually-hidden"><?php echo Text::_(Datasets::LABELS[$kind]); ?></caption>
                <thead>
                    <tr>
                        <?php if ($this->canChangeState) : ?>
                            <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <?php endif; ?>
                        <?php if ($featuredButton !== null) : ?>
                            <th scope="col" class="w-1 text-center"><?php echo HTMLHelper::_('searchtools.sort', 'JFEATURED', 'a.featured', $direction, $order); ?></th>
                        <?php endif; ?>
                        <th scope="col" class="w-5 text-center"><?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'a.state', $direction, $order); ?></th>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', $kind === 'postcodes' ? 'COM_CSC_CODE' : 'JFIELD_NAME_LABEL', 'a.name', $direction, $order); ?></th>
                        <?php if ($secondary !== null) : ?>
                            <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', $secondary, 'a.native', $direction, $order); ?></th>
                        <?php endif; ?>
                        <?php foreach ($columns as $label) : ?>
                            <th scope="col"><?php echo Text::_($label); ?></th>
                        <?php endforeach; ?>
                        <th scope="col" class="w-5 text-end"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $direction, $order); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($this->items as $i => $item) : ?>
                        <?php
                        $state = (int) $item->state;
                        $hiddenByParent = $state === 1 && (int) $item->effective_state === 0;
                        ?>
                        <tr>
                            <?php if ($this->canChangeState) : ?>
                                <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->name); ?></td>
                            <?php endif; ?>
                            <?php if ($featuredButton !== null) : ?>
                                <td class="text-center">
                                    <?php echo $featuredButton->render((int) $item->featured, $i, [
                                        'task_prefix' => $itemView . '.',
                                        'disabled' => !$this->canChangeState,
                                        'id' => 'featured-' . $item->id,
                                    ]); ?>
                                </td>
                            <?php endif; ?>
                            <td class="text-center">
                                <?php echo $publishedButton->render($state, $i, [
                                    'task_prefix' => $itemView . '.',
                                    'disabled' => !$this->canChangeState,
                                    'id' => 'state-' . $item->id,
                                ]); ?>
                                <?php if ($hiddenByParent) : ?>
                                    <small class="d-block text-body-secondary"><?php echo Text::_('COM_CSC_INHERITED_UNPUBLISHED'); ?></small>
                                <?php endif; ?>
                            </td>
                            <th scope="row">
                                <a href="<?php echo Route::_('index.php?option=com_csc&' . $itemLink . '&id=' . (int) $item->id); ?>">
                                    <?php if ($kind === 'postcodes') : ?>
                                        <bdi dir="ltr"><?php echo $this->escape($item->name); ?></bdi>
                                    <?php else : ?>
                                        <?php echo $this->escape($item->name); ?>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <?php if ($secondary !== null) : ?>
                                <td><?php echo $this->escape($item->native ?: ''); ?></td>
                            <?php endif; ?>
                            <?php foreach ($columns as $column => $label) : ?>
                                <?php $value = $item->$column ?? ''; ?>
                                <?php if ($column === 'iso2' && !empty($item->iso3)) :
                                    $value .= ' / ' . $item->iso3;
                                endif; ?>
                                <td>
                                    <?php if (in_array($column, ['iso2', 'iso3166_2'], true)) : ?>
                                        <bdi dir="ltr"><?php echo $this->escape((string) $value); ?></bdi>
                                    <?php else : ?>
                                        <?php echo $this->escape((string) $value); ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="text-end"><bdi dir="ltr"><?php echo (int) $item->id; ?></bdi></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php echo $this->pagination->getListFooter(); ?>
    <?php endif; ?>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
