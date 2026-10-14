<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses;

/**
 * The shape returned by Query.lesson(id:) — a single lesson lookup.
 *
 * The curriculum-shaped Lesson DTO (id, lessonType, title, takeUrl, content)
 * has no room for the draft flag or the owning chapter/course that the lookup
 * query selects, so this separate DTO models exactly those fields.
 */
final class LessonLookup
{
    public function __construct(
        public int      $id,
        public string   $title,
        public bool     $draft,
        public ?string  $lessonType = null,
        public ?string  $takeUrl = null,
        public ?Chapter $chapter = null,
        public ?Course  $course = null,
    )
    {
    }
}
