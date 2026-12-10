<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Block\Adminhtml\System\Config;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

/**
 * SMTP username and password fields that the browser must not fill in.
 *
 * Without this, a browser that remembers the admin login fills both fields with it, and saving the page stores the
 * admin credentials as SMTP credentials.
 */
class NoAutofill extends Field
{
    /**
     * @inheritdoc
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $type = (string) $element->getType();
        $value = in_array($type, ['obscure', 'password'], true) ? 'new-password' : 'off';
        $html = (string) parent::_getElementHtml($element);

        // Text and obscure elements do not render an "autocomplete" attribute, so it is added to their input tag.
        $position = strpos($html, '<input');
        if ($position === false || str_contains(substr($html, $position, 400), 'autocomplete=')) {
            return $html;
        }

        return substr_replace($html, '<input autocomplete="' . $value . '"', $position, strlen('<input'));
    }
}
