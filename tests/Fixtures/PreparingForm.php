<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Tests\Fixtures;

use TranquilTools\FormBuilder\AbstractForm;
use TranquilTools\FormBuilder\Fields\Repeater;
use TranquilTools\FormBuilder\Fields\Tags;
use TranquilTools\FormBuilder\Fields\Text;
use TranquilTools\FormBuilder\Fields\Wysiwyg;

class PreparingForm extends AbstractForm
{
    public function fields(): array
    {
        return [
            Text::make('code')->uppercase()->rules(['required', 'in:ABC']),
            Tags::make('labels')->rules(['required']),
            Repeater::make('rows')->fields([
                Tags::make('labels'),
            ]),
            Wysiwyg::make('body')->sanitize(),
        ];
    }
}
