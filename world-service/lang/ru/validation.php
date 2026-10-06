<?php

declare(strict_types=1);

/*
| Русские сообщения валидации world-service (TICKET-039): без них 422 приходит
| с английскими формулировками, что сбивает пользователя в конструкторе миров.
*/
return [
    'accepted' => 'Поле «:attribute» должно быть принято.',
    'array' => 'Поле «:attribute» должно быть массивом.',
    'boolean' => 'Поле «:attribute» должно быть true или false.',
    'confirmed' => 'Подтверждение поля «:attribute» не совпадает.',
    'date' => 'Поле «:attribute» должно быть корректной датой.',
    'different' => 'Поля «:attribute» и «:other» должны различаться.',
    'email' => 'Поле «:attribute» должно быть корректным e-mail.',
    'exists' => 'Выбранное значение для «:attribute» некорректно.',
    'in' => 'Выбранное значение для «:attribute» некорректно.',
    'integer' => 'Поле «:attribute» должно быть целым числом.',
    'json' => 'Поле «:attribute» должно быть корректной JSON-строкой.',
    'numeric' => 'Поле «:attribute» должно быть числом.',
    'regex' => 'Поле «:attribute» имеет недопустимый формат.',
    'required' => 'Поле «:attribute» обязательно для заполнения.',
    'string' => 'Поле «:attribute» должно быть строкой.',
    'unique' => 'Такое значение «:attribute» уже занято.',
    'url' => 'Поле «:attribute» должно быть корректной ссылкой.',

    'min' => [
        'array' => 'Поле «:attribute» должно содержать не менее :min элементов.',
        'file' => 'Файл «:attribute» должен быть не меньше :min КБ.',
        'numeric' => 'Поле «:attribute» должно быть не меньше :min.',
        'string' => 'Поле «:attribute» должно содержать не менее :min символов.',
    ],
    'max' => [
        'array' => 'Поле «:attribute» должно содержать не более :max элементов.',
        'file' => 'Файл «:attribute» должен быть не больше :max КБ.',
        'numeric' => 'Поле «:attribute» должно быть не больше :max.',
        'string' => 'Поле «:attribute» должно содержать не более :max символов.',
    ],
    'between' => [
        'array' => 'Поле «:attribute» должно содержать от :min до :max элементов.',
        'numeric' => 'Поле «:attribute» должно быть от :min до :max.',
        'string' => 'Поле «:attribute» должно содержать от :min до :max символов.',
    ],

    'attributes' => [
        'title' => 'название',
        'tagline' => 'слоган',
        'genre' => 'жанр',
        'tags' => 'теги',
        'tags.*' => 'тег',
        'description' => 'описание мира',
        'rules' => 'правила мира',
        'tone' => 'тон',
        'visibility' => 'видимость',
        'nsfw' => 'метка 18+',
        'cover_image_url' => 'ссылка на обложку',
        'name' => 'название',
        'personality' => 'характер',
        'speaking_style' => 'манера речи',
        'greetings' => 'приветствия',
        'greetings.*' => 'приветствие',
        'is_start' => 'стартовая локация',
        'entry_condition' => 'условие появления',
        'always_on' => 'всегда включено',
        'keywords' => 'ключевые слова',
        'keywords.*' => 'ключевое слово',
        'content' => 'содержимое',
        'permission' => 'право доступа',
        'temperature' => 'температура',
        'top_p' => 'top_p',
        'max_tokens' => 'максимум токенов',
        'model' => 'модель',
        'system_prompt' => 'системный промпт',
    ],

    /*
    | Пользовательские формулировки для доменных правил (см. StoreWorldRequest).
    */
    'custom' => [
        'tags.*' => [
            'regex' => 'Тег может содержать только строчные латинские буквы, цифры и дефис (например: dark-fantasy).',
        ],
        'cover_image_url' => [
            'url' => 'Обложка должна быть корректной ссылкой (http/https).',
        ],
    ],
];
