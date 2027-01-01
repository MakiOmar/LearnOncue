<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id',
        'question',
        'type',
        'points',
        'explanation',
        'media',
        'settings',
        'order_index',
        'is_required',
    ];

    protected $casts = [
        'points' => 'decimal:2',
        'media' => 'array',
        'settings' => 'array',
        'is_required' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (QuizQuestion $question) {
            foreach (['question', 'explanation'] as $field) {
                if (is_string($question->{$field})) {
                    $question->{$field} = \App\Support\HtmlSanitizer::sanitize($question->{$field});
                }
            }
        });
    }

    // Relationships
    public function translations(): HasMany
    {
        return $this->hasMany(QuizQuestionTranslation::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuizOption::class, 'question_id')->orderBy('order_index');
    }

    // Scopes
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeRequired($query)
    {
        return $query->where('is_required', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('order_index');
    }

    // Accessors
    public function getDisplayQuestionAttribute()
    {
        return (string) $this->question;
    }

    public function getDisplayExplanationAttribute()
    {
        return $this->explanation;
    }

    public function getCorrectOptionsAttribute()
    {
        return $this->options()->where('is_correct', true)->get();
    }

    public function getCorrectOptionIdsAttribute()
    {
        return $this->options()->where('is_correct', true)->pluck('id')->toArray();
    }

    // Methods
    public function calculateScore($userAnswer)
    {
        switch ($this->type) {
            case 'multiple_choice':
                return $this->calculateMultipleChoiceScore($userAnswer);
            case 'true_false':
                return $this->calculateTrueFalseScore($userAnswer);
            case 'fill_blank':
                return $this->calculateFillBlankScore($userAnswer);
            case 'essay':
                return $this->calculateEssayScore($userAnswer);
            case 'matching':
                return $this->calculateMatchingScore($userAnswer);
            case 'ordering':
                return $this->calculateOrderingScore($userAnswer);
            case 'drag_drop':
                return $this->calculateDragDropScore($userAnswer);
            default:
                return 0;
        }
    }

    private function calculateMultipleChoiceScore($userAnswer)
    {
        if (is_array($userAnswer)) {
            // Multiple selection
            $correctOptions = $this->correct_option_ids;
            $userOptions = array_map('intval', $userAnswer);
            
            if (count($correctOptions) === count($userOptions) && 
                empty(array_diff($correctOptions, $userOptions))) {
                return $this->points;
            }
            
            // Partial credit for some correct answers
            $correctCount = count(array_intersect($userOptions, $correctOptions));
            $totalCorrect = count($correctOptions);
            
            return ($correctCount / $totalCorrect) * $this->points;
        } else {
            // Single selection
            $correctOptions = $this->correct_option_ids;
            return in_array((int)$userAnswer, $correctOptions) ? $this->points : 0;
        }
    }

    private function calculateTrueFalseScore($userAnswer)
    {
        $correctOptions = $this->correct_option_ids;
        return in_array((int)$userAnswer, $correctOptions) ? $this->points : 0;
    }

    private function calculateFillBlankScore($userAnswer)
    {
        $correctAnswers = $this->options()->where('is_correct', true)->pluck('option_text')->toArray();
        $settingsAnswers = $this->settings['answers'] ?? [];
        $correctAnswers = array_merge($correctAnswers, is_array($settingsAnswers) ? $settingsAnswers : []);
        $correctAnswers = array_filter(array_map(fn ($a) => strtolower(trim((string) $a)), $correctAnswers));

        if (empty($correctAnswers)) {
            return 0;
        }

        if (is_array($userAnswer)) {
            $score = 0;
            foreach ($userAnswer as $answer) {
                if (in_array(strtolower(trim((string) $answer)), $correctAnswers, true)) {
                    $score += $this->points / count($userAnswer);
                }
            }

            return $score;
        }

        return in_array(strtolower(trim((string) $userAnswer)), $correctAnswers, true) ? $this->points : 0;
    }

    private function calculateEssayScore($userAnswer)
    {
        // Essay questions typically require manual grading
        // For now, return 0 (needs manual review)
        return 0;
    }

    private function calculateMatchingScore($userAnswer)
    {
        if (!is_array($userAnswer)) return 0;
        
        $correctMatches = $this->options()->where('is_correct', true)->with('translations')->get();
        $totalMatches = $correctMatches->count();
        $correctCount = 0;
        $matched = [];

        // Students answer with the translated text they were shown.
        foreach ($userAnswer as $left => $right) {
            if (! is_string($right) || $right === '') {
                continue;
            }
            $match = $correctMatches->first(fn (QuizOption $option) => ! isset($matched[$option->id])
                && collect([$option])->concat($option->translations)->contains(
                    fn ($pair) => (string) $pair->option_text === (string) $left && $pair->explanation === $right
                ));
            if ($match) {
                $matched[$match->id] = true;
                $correctCount++;
            }
        }
        
        return $totalMatches > 0 ? ($correctCount / $totalMatches) * $this->points : 0;
    }

    private function calculateOrderingScore($userAnswer)
    {
        if (!is_array($userAnswer)) return 0;
        
        $correctOrder = $this->options()->orderBy('order_index')->pluck('id')->toArray();
        $userOrder = array_map('intval', $userAnswer);
        
        if ($correctOrder === $userOrder) {
            return $this->points;
        }
        
        // Partial credit for correct positions
        $correctPositions = 0;
        foreach ($userOrder as $index => $optionId) {
            if (isset($correctOrder[$index]) && $correctOrder[$index] === $optionId) {
                $correctPositions++;
            }
        }
        
        return ($correctPositions / count($correctOrder)) * $this->points;
    }

    private function calculateDragDropScore($userAnswer)
    {
        // Similar to matching but with drag and drop interface
        return $this->calculateMatchingScore($userAnswer);
    }

    public function getOptionsForAttempt($shuffle = null)
    {
        $query = $this->options();
        
        if ($shuffle ?? $this->quiz->shuffle_options) {
            $query->inRandomOrder();
        } else {
            $query->orderBy('order_index');
        }
        
        return $query->get();
    }

    public function validateAnswer($userAnswer)
    {
        switch ($this->type) {
            case 'multiple_choice':
                return $this->validateMultipleChoice($userAnswer);
            case 'true_false':
                return $this->validateTrueFalse($userAnswer);
            case 'fill_blank':
                return $this->validateFillBlank($userAnswer);
            case 'essay':
                return $this->validateEssay($userAnswer);
            case 'matching':
                return $this->validateMatching($userAnswer);
            case 'ordering':
                return $this->validateOrdering($userAnswer);
            case 'drag_drop':
                return $this->validateDragDrop($userAnswer);
            default:
                return false;
        }
    }

    private function validateMultipleChoice($userAnswer)
    {
        if (is_array($userAnswer)) {
            return !empty($userAnswer) && count($userAnswer) <= $this->options()->count();
        } else {
            return !empty($userAnswer) && $this->options()->where('id', $userAnswer)->exists();
        }
    }

    private function validateTrueFalse($userAnswer)
    {
        return ! empty($userAnswer) && $this->options()->where('id', (int) $userAnswer)->exists();
    }

    private function validateFillBlank($userAnswer)
    {
        return !empty(trim($userAnswer));
    }

    private function validateEssay($userAnswer)
    {
        return !empty(trim($userAnswer));
    }

    private function validateMatching($userAnswer)
    {
        return is_array($userAnswer) && !empty($userAnswer);
    }

    private function validateOrdering($userAnswer)
    {
        return is_array($userAnswer) && count($userAnswer) === $this->options()->count();
    }

    private function validateDragDrop($userAnswer)
    {
        return is_array($userAnswer) && !empty($userAnswer);
    }
}
