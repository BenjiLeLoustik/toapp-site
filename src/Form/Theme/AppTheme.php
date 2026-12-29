<?php

declare(strict_types=1);

namespace App\Form\Theme;

use App\Icon\Enum\Icon;
use App\Icon\IconRenderer;
use NeoPHP\Component\Form\Model\FormView;
use NeoPHP\Component\Form\Renderer\FormRenderer;
use NeoPHP\Component\Form\Theme\DefaultTheme;

class AppTheme extends DefaultTheme
{
    public function __construct(
        private IconRenderer $icons,
    ) {
    }

    public function formRow(FormView $view, array $vars, FormRenderer $renderer): string
    {
        $widgetVars = $this->rowWidgetVars($vars);
        $describedBy = [];

        if (!empty($vars['help'])) {
            $describedBy[] = $vars['id'] . '_help';
        }

        if (!empty($vars['errors'])) {
            $describedBy[] = $vars['id'] . '_errors';
        }

        if ($describedBy !== []) {
            $widgetVars['attr']['aria-describedby'] = implode(' ', $describedBy);
        }

        return '<div' . $this->attributes($this->addClass($this->rowAttributes($view, $vars), 'field')) . '>'
            . $renderer->label($view, null, $this->rowLabelVars($vars))
            . $renderer->widget($view, $widgetVars)
            . $renderer->help($view, $this->rowHelpVars($vars))
            . ($vars['compound'] ? '' : $renderer->errors($view))
            . '</div>';
    }

    public function repeatedRow(FormView $view, array $vars, FormRenderer $renderer): string
    {
        $html = '<div class="field-group">' . $renderer->errors($view);

        foreach ($view->children as $child) {
            $html .= $renderer->row($child);
        }

        return $html . '</div>';
    }

    public function checkboxRow(FormView $view, array $vars, FormRenderer $renderer): string
    {
        $widgetVars = $this->rowWidgetVars($vars);
        $widgetVars['attr'] = $this->addClass((array) ($widgetVars['attr'] ?? []), 'switch') + ['role' => 'switch'];

        return '<div' . $this->attributes($this->addClass($this->rowAttributes($view, $vars), 'checkbox-field')) . '>'
            . '<label class="checkbox">'
            . $renderer->widget($view, $widgetVars)
            . '<span>' . $this->e($vars['label'] ?? '') . '</span>'
            . '</label>'
            . $renderer->help($view, $this->rowHelpVars($vars))
            . $renderer->errors($view)
            . '</div>';
    }

    public function formWidgetSimple(FormView $view, array $vars, FormRenderer $renderer): string
    {
        if (!in_array($vars['type'] ?? 'text', ['hidden', 'file'], true)) {
            $vars['attr'] = $this->addClass((array) ($vars['attr'] ?? []), 'input');
        }

        return parent::formWidgetSimple($view, $vars, $renderer);
    }

    public function textareaWidget(FormView $view, array $vars, FormRenderer $renderer): string
    {
        $vars['attr'] = $this->addClass((array) ($vars['attr'] ?? []), 'input');

        return parent::textareaWidget($view, $vars, $renderer);
    }

    public function formLabel(FormView $view, array $vars, FormRenderer $renderer): string
    {
        $vars['label_attr'] = $this->addClass((array) ($vars['label_attr'] ?? []), 'field__label');

        return parent::formLabel($view, $vars, $renderer);
    }

    public function formErrors(FormView $view, array $vars, FormRenderer $renderer): string
    {
        $errors = (array) ($vars['errors'] ?? []);

        if ($errors === []) {
            return '';
        }

        if ($view->parent === null) {
            $html = '<div class="alert alert--danger" role="alert">' . $this->icons->render(Icon::CircleAlert) . '<div>';

            foreach ($errors as $error) {
                $html .= '<p>' . $this->e($error) . '</p>';
            }

            return $html . '</div></div>';
        }

        $html = '<div id="' . $this->e($vars['id'] . '_errors') . '">';

        foreach ($errors as $error) {
            $html .= '<p class="field__error">' . $this->e($error) . '</p>';
        }

        return $html . '</div>';
    }

    public function formHelp(FormView $view, array $vars, FormRenderer $renderer): string
    {
        if (empty($vars['help'])) {
            return '';
        }

        return '<p' . $this->attributes(['id' => $vars['id'] . '_help'] + $this->addClass((array) ($vars['help_attr'] ?? []), 'field__hint')) . '>' . $this->e($vars['help']) . '</p>';
    }
}