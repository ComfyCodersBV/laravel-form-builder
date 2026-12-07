<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Tests\Fixtures;

use TranquilTools\FormBuilder\AbstractForm;
use TranquilTools\FormBuilder\Fields\Date;
use TranquilTools\FormBuilder\Fields\Money;
use TranquilTools\FormBuilder\Fields\Tags;
use TranquilTools\FormBuilder\Fields\Text;
use TranquilTools\FormBuilder\Fields\Translatable;
use TranquilTools\FormBuilder\Fields\Wysiwyg;

class NormalizingForm extends AbstractForm
{
    public function fields(): array
    {
        return [
            Text::make('title')->rules(['required', 'string']),
            Wysiwyg::make('body')->sanitize()->rules(['required', 'string']),
            Money::make('price')->rules(['required']),
            Date::make('starts_at')->enableTime()->timezone('Europe/Amsterdam'),
            Tags::make('labels'),
            Translatable::make('name')->locales([
                'nl',
                'en',
            ]),
        ];
    }
}
