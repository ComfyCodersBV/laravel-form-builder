<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Fields;

use Illuminate\Support\HtmlString;
use InvalidArgumentException;
use TranquilTools\FormBuilder\SafeHref;

class Button extends BaseField
{
    protected string $type = 'button';

    protected ?string $cancelLabel = null;

    protected ?string $confirmTitle = null;

    protected ?string $confirmMessage = null;

    protected ?string $deleteUrl = null;

    protected ?string $variant = null;

    protected ?string $labelHtml = null;

    protected ?string $ariaLabel = null;

    protected ?string $labelExpression = null;

    protected ?string $disabledIf = null;

    protected ?string $emit = null;

    protected ?string $icon = null;

    protected bool $iconSet = false;

    public function label(string|HtmlString $label): static
    {
        if ($label instanceof HtmlString) {
            $this->labelHtml = $label->toHtml();
            $text = trim(strip_tags($this->labelHtml));
            $this->label = $text === '' ? null : $text;

            return $this;
        }

        $this->labelHtml = null;

        return parent::label($label);
    }

    public function ariaLabel(string $label): static
    {
        $this->ariaLabel = $label;

        return $this;
    }

    public function labelExpression(string $expression): static
    {
        $this->labelExpression = $expression;

        return $this;
    }

    public function disabledIf(string $expression): static
    {
        $this->disabledIf = $expression;

        return $this;
    }

    public function emit(string $event): static
    {
        if (trim($event) === '') {
            throw new InvalidArgumentException(sprintf(
                'The button "%s" emits an event without a name. Pass a name, for example ->emit(\'make-rows\').',
                $this->getName() ?? 'button',
            ));
        }

        $this->emit = $event;

        return $this;
    }

    public function icon(?string $name): static
    {
        $this->icon = $name === '' ? null : $name;
        $this->iconSet = true;

        return $this;
    }

    protected function resolvedIcon(): ?string
    {
        return $this->icon;
    }

    public function cancelLabel(string $label): static
    {
        $this->cancelLabel = $label;

        return $this;
    }

    public function confirmTitle(string $title): static
    {
        $this->confirmTitle = $title;

        return $this;
    }

    public function confirmMessage(string $message): static
    {
        $this->confirmMessage = $message;

        return $this;
    }

    public function deleteUrl(string $url): static
    {
        $this->deleteUrl = $url;

        return $this;
    }

    public function variant(string $variant): static
    {
        $this->variant = $variant;

        return $this;
    }

    public function toSchema(): array
    {
        if (! is_null($this->emit) && ! is_null($this->deleteUrl)) {
            throw new InvalidArgumentException(sprintf(
                'The button "%s" has a delete URL and emits "%s". A button with a delete URL sends the DELETE request itself and never emits. Drop one of the two.',
                $this->getName() ?? 'button',
                $this->emit,
            ));
        }

        $schema = parent::toSchema();
        $confirmTitle = $this->schemaConfirmTitle();
        $confirmMessage = $this->schemaConfirmMessage();
        $cancelLabel = $this->cancelLabel;

        if (! is_null($confirmTitle) || ! is_null($confirmMessage)) {
            $cancelLabel ??= trans('form-builder::buttons.cancel');
        }

        return array_merge($schema, array_filter([
            'cancelLabel' => $cancelLabel,
            'confirmTitle' => $confirmTitle,
            'confirmMessage' => $confirmMessage,
            'deleteUrl' => SafeHref::isSafe($this->deleteUrl) ? $this->deleteUrl : null,
            'variant' => $this->variant,
            'labelHtml' => $this->labelHtml,
            'ariaLabel' => $this->ariaLabel,
            'labelExpression' => $this->labelExpression,
            'disabledIf' => $this->disabledIf,
            'emit' => $this->emit,
            'icon' => $this->resolvedIcon(),
        ]));
    }

    protected function schemaConfirmTitle(): ?string
    {
        return $this->confirmTitle;
    }

    protected function schemaConfirmMessage(): ?string
    {
        return $this->confirmMessage;
    }
}
