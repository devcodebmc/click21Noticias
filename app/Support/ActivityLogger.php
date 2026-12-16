<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function record(string $event, ?Model $subject = null, array $properties = []): void
    {
        $request = app(Request::class);

        ActivityLog::create([
            'user_id' => $request->user()?->getAuthIdentifier(),
            'event' => $event,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'subject_label' => self::subjectLabel($subject),
            'properties' => $properties ?: null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent()
                ? mb_substr($request->userAgent(), 0, 500)
                : null,
        ]);
    }

    private static function subjectLabel(?Model $subject): ?string
    {
        if (! $subject) {
            return null;
        }

        return match (true) {
            isset($subject->title) => (string) $subject->title,
            isset($subject->name) => (string) $subject->name,
            isset($subject->email) => (string) $subject->email,
            default => class_basename($subject).' #'.$subject->getKey(),
        };
    }
}
