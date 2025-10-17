<?php

namespace App\Services;

use App\Models\LiveLesson;
use Illuminate\Support\Str;

class JitsiService
{
    private string $jitsiDomain;
    private string $jitsiApiKey;
    private string $jitsiAppId;
    private bool $useJWT;

    public function __construct()
    {
        $this->jitsiDomain = config('services.jitsi.domain', 'meet.jit.si');
        $this->jitsiApiKey = config('services.jitsi.api_key', '');
        $this->jitsiAppId = config('services.jitsi.app_id', '');
        $this->useJWT = config('services.jitsi.use_jwt', false);
    }

    /**
     * Create a Jitsi meeting room
     */
    public function createRoom(LiveLesson $liveLesson): array
    {
        // Generate a unique room name
        $roomName = $this->generateRoomName($liveLesson);
        
        // Generate meeting URL
        $meetingUrl = $this->generateMeetingUrl($roomName);
        
        // Generate JWT token if enabled
        $token = null;
        if ($this->useJWT) {
            $token = $this->generateJWT($liveLesson, $roomName);
        }

        return [
            'room_id' => $roomName,
            'meeting_url' => $meetingUrl,
            'meeting_id' => $roomName,
            'jwt_token' => $token,
            'domain' => $this->jitsiDomain,
            'config' => $this->getDefaultConfig($liveLesson)
        ];
    }

    /**
     * Generate room name
     */
    private function generateRoomName(LiveLesson $liveLesson): string
    {
        // Format: learnoncue-course-{course_id}-lesson-{lesson_id}-{random}
        $prefix = config('app.name', 'learnoncue');
        $courseId = $liveLesson->course_id;
        $lessonId = $liveLesson->lesson_id;
        $random = Str::random(8);
        
        return strtolower("{$prefix}-course-{$courseId}-lesson-{$lessonId}-{$random}");
    }

    /**
     * Generate meeting URL
     */
    private function generateMeetingUrl(string $roomName): string
    {
        return "https://{$this->jitsiDomain}/{$roomName}";
    }

    /**
     * Generate JWT token for secure meetings
     */
    private function generateJWT(LiveLesson $liveLesson, string $roomName): string
    {
        if (!$this->useJWT || !$this->jitsiApiKey || !$this->jitsiAppId) {
            return '';
        }

        $payload = [
            'aud' => 'jitsi',
            'iss' => $this->jitsiAppId,
            'sub' => $this->jitsiDomain,
            'room' => $roomName,
            'exp' => time() + ($liveLesson->duration_minutes * 60) + 3600, // Duration + 1 hour buffer
            'context' => [
                'user' => [
                    'id' => $liveLesson->instructor_id,
                    'name' => $liveLesson->instructor->name,
                    'email' => $liveLesson->instructor->email,
                    'moderator' => true
                ],
                'features' => [
                    'recording' => $liveLesson->is_recorded,
                    'livestreaming' => false,
                    'transcription' => false
                ]
            ]
        ];

        return \Firebase\JWT\JWT::encode($payload, $this->jitsiApiKey, 'HS256');
    }

    /**
     * Generate participant token
     */
    public function generateParticipantToken(LiveLesson $liveLesson, $user): string
    {
        if (!$this->useJWT) {
            return '';
        }

        $payload = [
            'aud' => 'jitsi',
            'iss' => $this->jitsiAppId,
            'sub' => $this->jitsiDomain,
            'room' => $liveLesson->room_id,
            'exp' => time() + ($liveLesson->duration_minutes * 60) + 3600,
            'context' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'moderator' => $liveLesson->instructor_id === $user->id
                ]
            ]
        ];

        return \Firebase\JWT\JWT::encode($payload, $this->jitsiApiKey, 'HS256');
    }

    /**
     * Get default Jitsi configuration
     */
    private function getDefaultConfig(LiveLesson $liveLesson): array
    {
        return [
            'startWithAudioMuted' => $liveLesson->mute_participants_on_entry,
            'startWithVideoMuted' => false,
            'enableWelcomePage' => false,
            'enableClosePage' => false,
            'prejoinPageEnabled' => $liveLesson->enable_waiting_room,
            'disableInviteFunctions' => false,
            'doNotStoreRoom' => true,
            'enableNoisyMicDetection' => true,
            'enableNoAudioDetection' => true,
            'enableWalkthrough' => false,
            'startScreenSharing' => false,
            'disableProfile' => false,
            'hiddenPremeetingButtons' => ['microphone'],
            'toolbarButtons' => $this->getToolbarButtons($liveLesson),
            'conferenceInfo' => [
                'alwaysVisible' => ['recording', 'livestreaming'],
                'autoHide' => ['subject', 'conference-timer', 'participants-count', 'e2ee', 'transcribing', 'video-quality']
            ],
            'prejoinConfig' => [
                'enabled' => $liveLesson->enable_waiting_room,
                'hideDisplayName' => false,
                'hideExtraJoinButtons' => []
            ],
            'disableModeratorIndicator' => false,
            'moderatedRoomServiceUrl' => null,
            'enableLobbyChat' => $liveLesson->allow_chat,
            'hideConferenceTimer' => false,
            'p2p' => [
                'enabled' => false // Disable P2P for better recording
            ],
            'analytics' => [
                'disabled' => false,
                'rtcstatsEnabled' => true
            ],
            'recordingService' => [
                'enabled' => $liveLesson->is_recorded,
                'sharingEnabled' => true,
                'hideStorageWarning' => false
            ],
            'liveStreaming' => [
                'enabled' => false
            ],
            'fileRecordingsEnabled' => $liveLesson->is_recorded,
            'fileRecordingsServiceEnabled' => $liveLesson->is_recorded,
            'fileRecordingsServiceSharingEnabled' => true,
            'transcribingEnabled' => false,
            'autoCaptionOnRecord' => false,
            'disableReactions' => false,
            'giphy' => [
                'enabled' => false
            ],
            'localRecording' => [
                'enabled' => false,
                'format' => 'flac'
            ]
        ];
    }

    /**
     * Get toolbar buttons based on lesson settings
     */
    private function getToolbarButtons(LiveLesson $liveLesson): array
    {
        $buttons = [
            'camera',
            'microphone',
            'closedcaptions',
            'desktop',
            'fullscreen',
            'fodeviceselection',
            'hangup',
            'participants-pane',
            'profile',
            'raisehand',
            'settings',
            'shareaudio',
            'sharedvideo',
            'shortcuts',
            'tileview',
            'toggle-camera',
            'videoquality',
        ];

        if ($liveLesson->allow_chat) {
            $buttons[] = 'chat';
        }

        if ($liveLesson->enable_screen_share) {
            $buttons[] = 'desktop';
            $buttons[] = 'shareaudio';
        }

        if ($liveLesson->is_recorded) {
            $buttons[] = 'recording';
        }

        if ($liveLesson->enable_whiteboard) {
            $buttons[] = 'whiteboard';
        }

        return $buttons;
    }

    /**
     * Get meeting statistics
     */
    public function getMeetingStats(string $roomId): ?array
    {
        // This would connect to Jitsi API to get meeting statistics
        // For now, return null as it requires Jitsi Videobridge API access
        return null;
    }

    /**
     * End meeting
     */
    public function endMeeting(string $roomId): bool
    {
        // This would send a command to end the meeting
        // Requires Jitsi Videobridge API access
        return true;
    }

    /**
     * Get recording URL
     */
    public function getRecordingUrl(string $roomId): ?string
    {
        // This would fetch the recording URL from Jitsi
        // Requires Jibri (Jitsi Broadcasting Infrastructure) setup
        return null;
    }

    /**
     * Validate room exists
     */
    public function roomExists(string $roomId): bool
    {
        // Check if room is active
        // This would query Jitsi API
        return true;
    }
}

