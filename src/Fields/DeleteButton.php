<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Fields;

use InvalidArgumentException;

class DeleteButton extends Button
{
    protected string $type = 'delete';

    public function emit(string $event): static
    {
        throw new InvalidArgumentException(sprintf(
            'A delete button sends a DELETE request and cannot emit "%s". Use a Button with ->emit() and ->confirmTitle() to handle the action in Vue instead.',
            $event,
        ));
    }

    public function toSchema(): array
    {
        $schema = parent::toSchema();
        $schema['label'] ??= trans('form-builder::buttons.delete');

        return $schema;
    }

    protected function schemaConfirmTitle(): ?string
    {
        return parent::schemaConfirmTitle() ?? trans('form-builder::buttons.confirm-title');
    }

    protected function schemaConfirmMessage(): ?string
    {
        return parent::schemaConfirmMessage() ?? trans('form-builder::buttons.confirm-message');
    }
}
