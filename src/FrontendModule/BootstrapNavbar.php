<?php

namespace Kiwi\Contao\BootstrapBundle\FrontendModule;

use Contao\BackendTemplate;
use Contao\CoreBundle\File\Metadata;
use Contao\FilesModel;
use Contao\Module;
use Contao\ModuleModel;
use Contao\PageModel;
use Contao\StringUtil;
use Contao\System;
use Contao\Template;
use enshrined\svgSanitize\Sanitizer;
use Symfony\Component\HttpFoundation\Request;

/**
 * @property string $alt
 * @property string $animation may be '' or '0'
 * @property string $breakpoint
 * @property Template $Template
 * @property string $inlineSvg used as bool ('1' / '')
 * @property int $module
 * @property string $position @deprecated, see HTML_FIELDS
 * @property string|null $navbarHtmlOutBefore
 * @property string|null $navbarHtmlInBefore
 * @property string|null $navbarHtmlInAfter
 * @property string|null $navbarHtmlOutAfter
 */
class BootstrapNavbar extends Module
{
    /**
     * The custom HTML field for each position, keyed by the values of the legacy `position` select
     * Will be removed in v2.
     */
    public const HTML_FIELDS = [
        'out::before' => 'navbarHtmlOutBefore',
        'in::before' => 'navbarHtmlInBefore',
        'in::after' => 'navbarHtmlInAfter',
        'out::after' => 'navbarHtmlOutAfter',
    ];

    protected $strTemplate = 'mod_bootstrap_navbar';

    public function generate(): string
    {
        if (System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest(System::getContainer()->get('request_stack')->getCurrentRequest() ?? Request::create(''))) {
            $objTemplate = new BackendTemplate('be_wildcard');
            $objTemplate->wildcard = '### ' . strtoupper($GLOBALS['TL_LANG']['FMD']['bootstrapNavbar'][0]) . ' ###';
            $objTemplate->title = $this->headline;
            $objTemplate->id = $this->id;
            $objTemplate->link = $this->name;
            $objTemplate->href = 'contao/main.php?do=themes&amp;table=tl_module&amp;act=edit&amp;id=' . $this->id;

            return $objTemplate->parse();
        }

        return parent::generate();
    }

    protected function compile(): void
    {
        /** @var PageModel $objPage */
        global $objPage;

        if ($this->animation) {
            $GLOBALS['TL_FRAMEWORK_CSS'][] = 'bundles/kiwibootstrap/burger.css';
        }

        $objFile = FilesModel::findByPk($this->singleSRC);

        if ($objFile !== null) {
            $strAbsolutePath = System::getContainer()->getParameter('kernel.project_dir') . '/' . $objFile->path;
            $this->Template->singleSRC = $objFile->path;

            // Add a cache-busting parameter derived from the file's mtime, like Contao does for
            // layout scripts and stylesheets, so a replaced logo is not served from the cache.
            if (is_file($strAbsolutePath)) {
                $this->Template->singleSRC .= '?v=' . substr(md5((string) filemtime($strAbsolutePath)), 0, 8);
            }

            if ($this->inlineSvg && strtolower((string)$objFile->extension) === 'svg') {
                if (is_file($strAbsolutePath) && is_readable($strAbsolutePath)) {
                    $strSvg = file_get_contents($strAbsolutePath);

                    if ($strSvg !== false) {
                        $sanitizer = new Sanitizer();
                        $sanitizer->removeXMLTag(true);
                        $strSvg = $sanitizer->sanitize($strSvg);

                        if ($strSvg !== false) {
                            // Strip any remaining DOCTYPE / leading whitespace before <svg
                            $strSvg = preg_replace('/^.*?(?=<svg\b)/is', '', $strSvg);
                            $this->Template->inlineSingleSRC = $strSvg;
                        }
                    }
                }
            }

            // Resize the logo through the image studio when a size is set, so it is served as a
            // cacheable asset with width/height. Without a size the original path is output as before.
            if (!$this->Template->inlineSingleSRC && array_filter(StringUtil::deserialize($this->imgSize, true))) {
                try {
                    // The figure for the Twig template, its picture data for legacy html5 templates
                    $this->Template->logoFigure = System::getContainer()->get('contao.image.studio')
                        ->createFigureBuilder()
                        ->fromFilesModel($objFile)
                        ->setSize($this->imgSize)
                        ->setMetadata(new Metadata([Metadata::VALUE_ALT => (string) $this->alt]))
                        ->build();
                    $this->Template->logoPicture = $this->Template->logoFigure->getLegacyTemplateData()['picture'];
                } catch (\Exception $e) {
                    System::getContainer()->get('monolog.logger.contao')->error($e->getMessage());
                }
            }
        }

        $strLocalePrefix = '';
        if ($objPage->urlPrefix !== "") {
            $strLocalePrefix = '/' . $objPage->urlPrefix . '/';
        }
        $this->Template->localePrefix = $strLocalePrefix;

        // Twig templates cannot contain the {{env::base_url}} insert tag the legacy template prefixes this
        // with, so prefix the request's base URL like it does: it keeps a front controller in the URL
        // (e.g. /preview.php). Without a locale prefix link to the root, not to the current page ("").
        $objRequest = System::getContainer()->get('request_stack')->getCurrentRequest();

        if (null === $objRequest) {
            throw new \RuntimeException('The navbar module needs a request to build its home URL.');
        }

        $this->Template->homeUrl = $objRequest->getBaseUrl() . ($strLocalePrefix ?: '/');

        // From the shared per-request configuration (legacy templates build their own)
        $this->Template->breakpointSize = System::getContainer()->get('kiwi.contao.responsive.frontend')->getConfig()->arrBreakpoints[$this->breakpoint]['breakpoint'] ?? null;

        /** @var ModuleModel $objNavigation */
        $objNavigation = ModuleModel::findByPk($this->module);
        $strNavigationClass = null;

        if (null !== $objNavigation) {
            $strNavigationClass = $GLOBALS['FE_MOD']['navigationMenu'][$objNavigation->type] ?? null;
        }

        // A deleted navigation module, or one whose type is no longer a navigation module, leaves the navbar
        // without navigation instead of breaking the page
        if (null === $strNavigationClass) {
            $this->Template->navigationHTML = '';
        } else {
            /** @var Module $objNavigationModule */
            $objNavigationModule = new $strNavigationClass($objNavigation);
            $this->Template->navigationHTML = $objNavigationModule->generate();

        // Customized legacy templates output $this->html at $this->position: feed it from the field
        // for the stored position, so they keep rendering that position (other fields need a template update)
        // will be removed in v2
        $strField = self::HTML_FIELDS[$this->position] ?? null;
        $this->Template->html = null !== $strField ? $this->$strField : '';
        }
    }
}
