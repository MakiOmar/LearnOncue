<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'quiz_id',
        'attempt_number',
        'score',
        'percentage',
        'correct_answers',
        'total_questions',
        'time_taken_seconds',
        'status',
        'started_at',
        'completed_at',
        'answers',
        'results',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'percentage' => 'decimal:2',
        'answers' => 'array',
        'results' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    // Scopes
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByQuiz($query, $quizId)
    {
        return $query->where('quiz_id', $quizId);
    }

    public function scopeByAttempt($query, $attemptNumber)
    {
        return $query->where('attempt_number', $attemptNumber);
    }

    public function scopePassed($query)
    {
        return $query->whereHas('quiz', function ($q) {
            $q->whereRaw('quiz_attempts.percentage >= quizzes.passing_score');
        });
    }

    public function scopeFailed($query)
    {
        return $query->whereHas('quiz', function ($q) {
            $q->whereRaw('quiz_attempts.percentage < quizzes.passing_score');
        });
    }

    // Accessors
    public function getIsCompletedAttribute()
    {
        return $this->status === 'completed';
    }

    public function getIsInProgressAttribute()
    {
        return $this->status === 'in_progress';
    }

    public function getIsPassedAttribute()
    {
        return $this->percentage >= $this->quiz->passing_score;
    }

    public function getIsFailedAttribute()
    {
        return !$this->is_passed;
    }

    public function getTimeTakenFormattedAttribute()
    {
        $hours = floor($this->time_taken_seconds / 3600);
        $minutes = floor(($this->time_taken_seconds % 3600) / 60);
        $seconds = $this->time_taken_seconds % 60;

        if ($hours > 0) {
            return sprintf('%dh %dm %ds', $hours, $minutes, $seconds);
        } elseif ($minutes > 0) {
            return sprintf('%dm %ds', $minutes, $seconds);
        } else {
            return sprintf('%ds', $seconds);
        }
    }

    public function getDurationFormattedAttribute()
    {
        if (!$this->quiz->time_limit_minutes) {
            return 'No time limit';
        }

        $hours = floor($this->quiz->time_limit_minutes / 60);
        $minutes = $this->quiz->time_limit_minutes % 60;

        if ($hours > 0 && $minutes > 0) {
            return "{$hours}h {$minutes}m";
        } elseif ($hours > 0) {
            return "{$hours}h";
        } else {
            return "{$minutes}m";
        }
    }

    // Methods
    public function start()
    {
        $this->update([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
    }

    public function complete($answers, $results, ?array $scoreData = null)
    {
        $payload = [
            'status' => 'completed',
            'completed_at' => now(),
            'answers' => $answers,
            'results' => $results,
            'time_taken_seconds' => $this->started_at ? $this->started_at->diffInSeconds(now()) : 0,
        ];

        if ($scoreData) {
            $payload['score'] = $scoreData['earned_points'] ?? $scoreData['score'] ?? 0;
            $payload['percentage'] = $scoreData['percentage'] ?? 0;
            $payload['correct_answers'] = $scoreData['correct_answers'] ?? 0;
            $payload['total_questions'] = $scoreData['total_questions'] ?? 0;
        }

        $this->update($payload);
    }

    public function abandon()
    {
        $this->update([
            'status' => 'abandoned',
            'completed_at' => now(),
            'time_taken_seconds' => $this->started_at->diffInSeconds(now()),
        ]);
    }

    public function timeout()
    {
        $this->update([
            'status' => 'timeout',
            'completed_at' => now(),
            'time_taken_seconds' => $this->started_at->diffInSeconds(now()),
        ]);
    }

    public function calculateScore()
    {
        $quiz = $this->quiz;
        $answers = $this->answers ?? [];
        
        $totalPoints = 0;
        $earnedPoints = 0;
        $correctAnswers = 0;
        $totalQuestions = $quiz->questions()->count();

        foreach ($quiz->questions as $question) {
            $totalPoints += $question->points;
            
            if (isset($answers[$question->id])) {
                $questionScore = $question->calculateScore($answers[$question->id]);
                $earnedPoints += $questionScore;
                
                if ($questionScore > 0) {
                    $correctAnswers++;
                }
            }
        }

        $percentage = $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 2) : 0;

        $this->update([
            'score' => $earnedPoints,
            'percentage' => $percentage,
            'correct_answers' => $correctAnswers,
            'total_questions' => $totalQuestions,
        ]);

        return [
            'score' => $earnedPoints,
            'total_points' => $totalPoints,
            'percentage' => $percentage,
            'correct_answers' => $correctAnswers,
            'total_questions' => $totalQuestions,
        ];
    }

    public function getAnswerForQuestion($questionId)
    {
        return $this->answers[$questionId] ?? null;
    }

    public function setAnswerForQuestion($questionId, $answer)
    {
        $answers = $this->answers ?? [];
        $answers[$questionId] = $answer;
        $this->update(['answers' => $answers]);
    }

    public function getResultForQuestion($questionId)
    {
        return $this->results[$questionId] ?? null;
    }

    public function getDetailedResults()
    {
        $quiz = $this->quiz;
        $detailedResults = [];

        foreach ($quiz->questions as $question) {
            $userAnswer = $this->getAnswerForQuestion($question->id);
            $result = $this->getResultForQuestion($question->id);

            $detailedResults[] = [
                'question' => $question,
                'user_answer' => $userAnswer,
                'result' => $result,
                'is_correct' => $result['is_correct'] ?? false,
                'points_earned' => $result['points_earned'] ?? 0,
                'explanation' => $question->display_explanation,
            ];
        }

        return $detailedResults;
    }

    public function getGrade()
    {
        if ($this->percentage >= 90) return 'A';
        if ($this->percentage >= 80) return 'B';
        if ($this->percentage >= 70) return 'C';
        if ($this->percentage >= 60) return 'D';
        return 'F';
    }

    public function getGradeColor()
    {
        if ($this->percentage >= 90) return 'green';
        if ($this->percentage >= 80) return 'blue';
        if ($this->percentage >= 70) return 'yellow';
        if ($this->percentage >= 60) return 'orange';
        return 'red';
    }

    public function canReview()
    {
        return $this->quiz->allow_review && $this->is_completed;
    }

    public function canRetake()
    {
        if (!$this->is_completed) return false;
        
        $quiz = $this->quiz;
        $attempts = $quiz->attempts()->where('user_id', $this->user_id)->count();
        
        return $quiz->max_attempts === 0 || $attempts < $quiz->max_attempts;
    }
}
