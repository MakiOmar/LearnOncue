<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

class TranslationCompleteness
{
    public const ENTITY_COURSE = 'course';

    public const ENTITY_LESSON = 'lesson';

    public const ENTITY_QUIZ = 'quiz';

    public const ENTITY_QUIZ_QUESTION = 'quiz_question';

    public const ENTITY_QUIZ_OPTION = 'quiz_option';

    public const ENTITY_CONTENT = 'content';

    public const ENTITY_CONTENT_TOPIC = 'content_topic';

    public const ENTITY_EDUCATIONAL_STAGE = 'educational_stage';

    public const ENTITY_EDUCATIONAL_PATH = 'educational_path';

    public const ENTITY_LEVEL = 'level';

    public const ENTITY_SUBJECT = 'subject';

    public const ENTITY_SCHOOL_TYPE = 'school_type';

    public const ENTITY_SEMESTER = 'semester';

    public const ENTITY_CURRENCY = 'currency';

    public const ENTITY_SITE_SETTINGS = 'site_settings';

    /**
     * @return list<string>
     */
    public static function requiredFields(string $entityType): array
    {
        return match ($entityType) {
            self::ENTITY_COURSE,
            self::ENTITY_LESSON,
            self::ENTITY_QUIZ,
            self::ENTITY_CONTENT => ['title'],
            self::ENTITY_QUIZ_QUESTION => ['question'],
            self::ENTITY_QUIZ_OPTION => ['option_text'],
            self::ENTITY_CONTENT_TOPIC,
            self::ENTITY_EDUCATIONAL_STAGE,
            self::ENTITY_EDUCATIONAL_PATH,
            self::ENTITY_LEVEL,
            self::ENTITY_SUBJECT,
            self::ENTITY_SCHOOL_TYPE,
            self::ENTITY_SEMESTER,
            self::ENTITY_CURRENCY => ['name'],
            self::ENTITY_SITE_SETTINGS => ['site_name'],
            default => ['title'],
        };
    }

    public static function isComplete(Model $translation, string $entityType): bool
    {
        foreach (self::requiredFields($entityType) as $field) {
            $value = $translation->getAttribute($field);
            if (! is_string($value) || trim($value) === '') {
                return false;
            }
        }

        return true;
    }
}