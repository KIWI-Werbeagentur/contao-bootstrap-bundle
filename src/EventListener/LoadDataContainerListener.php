<?php

namespace Kiwi\Contao\BootstrapBundle\EventListener;

use Contao\CoreBundle\DataContainer\PaletteManipulator;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\Database;
use Contao\StringUtil;
use Contao\System;
use Kiwi\Contao\CmxBundle\DataContainer\PaletteManipulatorExtended;

#[AsHook('loadDataContainer', priority: -100)]
class LoadDataContainerListener
{
    public function __invoke(string $strTable): void
    {
        //add Bootstrap
        if ($strTable == 'tl_form_field') {
            PaletteManipulatorExtended::create()
                ->addField('responsiveHelpBlock', 'label', PaletteManipulator::POSITION_AFTER, 'type_legend')
                ->applyToAllPalettes('tl_form_field', ['default', 'explanation', 'fieldsetStart', 'fieldsetStop', 'html', 'hidden', 'submit']);

            PaletteManipulatorExtended::create()
                ->addField('responsiveInputAttribute', ['template_legend', 'expert_legend'], PaletteManipulator::POSITION_APPEND)
                ->applyToPalettes(['text', 'textarea', 'select'], 'tl_form_field');

            PaletteManipulatorExtended::create()
                ->addField('responsiveInlineOptions', ['layout_legend', 'expert_legend'], PaletteManipulator::POSITION_APPEND)
                ->applyToPalettes(['radio', 'checkbox'], 'tl_form_field');
        }
        if ($strTable == 'tl_module') {
            PaletteManipulatorExtended::create()
                ->addField('responsiveRowCols', 'items_legend', PaletteManipulator::POSITION_PREPEND)
                ->applyToSubpalette('addResponsiveChildren', 'tl_module');
        }
        if ($strTable == 'tl_content') {
            PaletteManipulatorExtended::create()
                ->addField('responsiveRowCols', 'items_legend', PaletteManipulator::POSITION_PREPEND)
                ->applyToSubpalette('addResponsiveChildren', 'tl_content')
                ->applyToPalettes($GLOBALS['responsive']['tl_content']['includePalettes']['container'], 'tl_content');

        }
        if ($strTable == 'tl_content' || $strTable == 'tl_module') {
            // The bundle unsets responsiveColsItems (responsiveRowCols replaces it), but responsive-base adds
            // it to palettes and subpalettes: remove it from all of them
            foreach (['palettes', 'subpalettes'] as $strType) {
                foreach ($GLOBALS['TL_DCA'][$strTable][$strType] ?? [] as $strName => $varFields) {
                    if (!\is_string($varFields) || !str_contains($varFields, 'responsiveColsItems')) {
                        continue;
                    }

                    $GLOBALS['TL_DCA'][$strTable][$strType][$strName] = PaletteManipulator::create()
                        ->removeField('responsiveColsItems')
                        ->applyToString($varFields, 'subpalettes' === $strType);
                }
            }
        }
        if ($strTable == 'tl_layout') {
            $GLOBALS['TL_DCA']['tl_layout']['fields']['framework']['default'] = array_unique(array_merge($GLOBALS['TL_DCA']['tl_layout']['fields']['framework']['default'] ?? [],["layout.css", "responsive.css", "bs_styles"]));
            $strDefaults = serialize($GLOBALS['TL_DCA']['tl_layout']['fields']['framework']['default']);
            $GLOBALS['TL_DCA']['tl_layout']['fields']['framework']['sql'] = "varchar(255) NOT NULL default '$strDefaults'";
        }
    }
}
