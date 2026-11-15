<?php

namespace Database\Seeders;

use App\Enums\RequestPriority;
use App\Enums\RequestStatus;
use App\Enums\RoleType;
use App\Models\ActivityLog;
use App\Models\RequestCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Seeds realistic requests with consistent assignments, status history and notifications.
 */
class DemoServiceRequestSeeder extends Seeder
{
    /**
     * Sample problems for each category: [title, description, location].
     *
     * @var array<string, array<int, array{0: string, 1: string, 2: string}>>
     */
    private const PROBLEMS = [
        'electrical-fault' => [
            ['No power in Room 204', 'There has been no electricity in the room since yesterday evening although the rest of the floor has power.', 'Hostel B, Room 204'],
            ['Sparking socket in lab', 'The wall socket beside workstation 12 sparks whenever a plug is inserted. It looks dangerous.', 'ICT Centre, Lab 2'],
            ['Corridor lights not working', 'All the fluorescent tubes along the first-floor corridor are off, making it very dark at night.', 'Faculty of Sciences, First Floor'],
        ],
        'furniture-damage' => [
            ['Broken chairs in LT1', 'About eight chairs in the third row of Lecture Theatre 1 have broken backrests.', 'Lecture Theatre 1'],
            ['Wardrobe door fell off', 'The door of the wardrobe came off its hinges and cannot be closed.', 'Hostel A, Room 115'],
            ['Office desk drawer jammed', 'The main drawer of my desk is jammed and holds examination scripts.', 'Admin Block, Office 7'],
        ],
        'plumbing-water' => [
            ['Leaking pipe in bathroom', 'The pipe under the wash-hand basin leaks continuously and the floor stays wet.', 'Hostel C, Block 2 Bathroom'],
            ['No water supply on second floor', 'Taps on the second floor have been dry for two days.', 'Hostel A, Second Floor'],
            ['Blocked toilet in staff room', 'The toilet in the staff common room is blocked and overflowing.', 'Faculty of Arts, Staff Room'],
        ],
        'internet-network' => [
            ['No Wi-Fi in the library', 'The campus Wi-Fi network is not visible anywhere on the library ground floor.', 'Library, Ground Floor'],
            ['Very slow internet in hostel', 'Internet speed in the hostel drops below 1 Mbps in the evenings, making online classes impossible.', 'Hostel B'],
            ['Network port not working', 'The LAN port in my office does not connect, and the light on the switch stays off.', 'Admin Block, Office 3'],
        ],
        'classroom-equipment' => [
            ['Projector not displaying', 'The projector powers on but shows "No signal" with both HDMI and VGA cables.', 'Lecture Theatre 2'],
            ['Faulty microphone in hall', 'The wireless microphone cuts out every few seconds during lectures.', 'Main Auditorium'],
            ['Smart board not responding', 'The smart board does not respond to touch input after the last power outage.', 'Faculty of Engineering, Room 12'],
        ],
        'hostel-maintenance' => [
            ['Broken door lock', 'The room door lock is broken and the room cannot be secured.', 'Hostel A, Room 108'],
            ['Cracked window pane', 'One of the window panes is cracked and lets in rain.', 'Hostel C, Room 21'],
            ['Ceiling leaking during rain', 'Water drips from the ceiling onto the bed whenever it rains.', 'Hostel B, Room 310'],
        ],
        'air-conditioning' => [
            ['Air conditioner leaking water', 'The split unit drips water onto the office floor while running.', 'Bursary, Office 2'],
            ['Ceiling fan making noise', 'The ceiling fan makes a loud grinding noise and wobbles at high speed.', 'Hostel A, Room 220'],
            ['AC not cooling in lecture hall', 'The air conditioners run but the hall stays hot during afternoon lectures.', 'Lecture Theatre 3'],
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        mt_srand(2026);

        $administrator = User::query()->withRole(RoleType::Administrator)->firstOrFail();

        $officers = collect([
            ['Emeka Nwosu', 'officer@campus.test'],
            ['Tunde Bakare', 'tunde.bakare@campus.test'],
            ['Fatima Bello', 'fatima.bello@campus.test'],
            ['Samuel Okon', 'samuel.okon@campus.test'],
        ])->map(fn (array $officer): User => DatabaseSeeder::createUser($officer[0], $officer[1], RoleType::MaintenanceOfficer, 'Works and Maintenance', '0803'.mt_rand(1000000, 9999999)));

        $requesters = collect([
            ['Chidi Eze', 'student@campus.test', RoleType::Student, 'Computer Science'],
            ['Dr. Ngozi Adeyemi', 'staff@campus.test', RoleType::Staff, 'Accounting'],
            ['Aisha Mohammed', 'aisha.mohammed@campus.test', RoleType::Student, 'Nursing'],
            ['Tobi Adebayo', 'tobi.adebayo@campus.test', RoleType::Student, 'Economics'],
            ['Kelechi Obi', 'kelechi.obi@campus.test', RoleType::Student, 'Mass Communication'],
            ['Zainab Yusuf', 'zainab.yusuf@campus.test', RoleType::Student, 'Information Technology'],
            ['Ifeanyi Okeke', 'ifeanyi.okeke@campus.test', RoleType::Student, 'Computer Science'],
            ['Mrs. Funmi Alade', 'funmi.alade@campus.test', RoleType::Staff, 'Bursary'],
            ['Mr. Bayo Ogunleye', 'bayo.ogunleye@campus.test', RoleType::Staff, 'Library'],
            ['Dr. Halima Sani', 'halima.sani@campus.test', RoleType::Staff, 'Faculty of Sciences'],
        ])->map(fn (array $requester): User => DatabaseSeeder::createUser($requester[0], $requester[1], $requester[2], $requester[3], '0805'.mt_rand(1000000, 9999999)));

        $categories = RequestCategory::query()->get()->keyBy('slug');

        $statusPlan = [
            ...array_fill(0, 18, RequestStatus::Completed),
            ...array_fill(0, 7, RequestStatus::InProgress),
            ...array_fill(0, 5, RequestStatus::Assigned),
            ...array_fill(0, 3, RequestStatus::OnHold),
            ...array_fill(0, 8, RequestStatus::Pending),
            ...array_fill(0, 2, RequestStatus::Cancelled),
        ];

        $problems = collect(self::PROBLEMS)->flatMap(fn (array $items, string $slug) => array_map(
            fn (array $problem): array => [$slug, ...$problem],
            $items,
        ))->values();

        foreach ($statusPlan as $index => $finalStatus) {
            [$slug, $title, $description, $location] = $problems[$index % $problems->count()];

            $requester = $index < 6 ? $requesters[$index % 2] : $this->pick($requesters->all());

            $this->seedRequest(
                requester: $requester,
                category: $categories[$slug],
                title: $title,
                description: $description,
                location: $location,
                finalStatus: $finalStatus,
                submittedAt: $this->submissionDate($index, $finalStatus),
                officers: $officers,
                administrator: $administrator,
            );
        }
    }

    /**
     * Create one request and replay its workflow so the history is consistent.
     *
     * @param  Collection<int, User>  $officers
     */
    private function seedRequest(
        User $requester,
        RequestCategory $category,
        string $title,
        string $description,
        string $location,
        RequestStatus $finalStatus,
        CarbonInterface $submittedAt,
        Collection $officers,
        User $administrator,
    ): void {
        $serviceRequest = ServiceRequest::create([
            'requester_id' => $requester->id,
            'request_category_id' => $category->id,
            'title' => $title,
            'description' => $description,
            'location' => $location,
            'priority' => $this->pick([RequestPriority::Low, RequestPriority::Medium, RequestPriority::Medium, RequestPriority::High, RequestPriority::Urgent]),
            'status' => RequestStatus::Pending,
        ]);

        $serviceRequest->forceFill([
            'created_at' => $submittedAt,
            'updated_at' => $submittedAt,
            'reference' => sprintf('SR-%s-%05d', $submittedAt->format('Y'), $serviceRequest->id),
        ])->saveQuietly();

        $this->logStatus($serviceRequest, $requester, null, RequestStatus::Pending, 'Request submitted.', $submittedAt);
        $this->logActivity($requester, 'service_request.created', "Submitted service request {$serviceRequest->reference}.", $serviceRequest, $submittedAt);

        if ($finalStatus === RequestStatus::Pending) {
            return;
        }

        $time = $submittedAt->copy();

        if ($finalStatus === RequestStatus::Cancelled) {
            $time = $this->advance($time, mt_rand(2, 20));
            $this->logStatus($serviceRequest, $requester, RequestStatus::Pending, RequestStatus::Cancelled, 'The problem resolved itself.', $time);
            $serviceRequest->forceFill(['status' => RequestStatus::Cancelled, 'updated_at' => $time])->saveQuietly();

            return;
        }

        $officer = $this->pick($officers->all());
        $time = $this->advance($time, mt_rand(1, 10));

        $serviceRequest->assignments()->create([
            'officer_id' => $officer->id,
            'assigned_by_id' => $administrator->id,
            'notes' => $this->pick([null, 'Please attend to this today.', 'Bring replacement parts.', 'Coordinate with the hall warden.']),
        ])->forceFill(['created_at' => $time, 'updated_at' => $time])->saveQuietly();

        $this->logStatus($serviceRequest, $administrator, RequestStatus::Pending, RequestStatus::Assigned, "Assigned to {$officer->name}.", $time);
        $this->logActivity($administrator, 'service_request.assigned', "Assigned {$serviceRequest->reference} to {$officer->name}.", $serviceRequest, $time);
        $this->notify($officer, $serviceRequest, 'New job assigned', "You have been assigned to {$serviceRequest->reference}: {$serviceRequest->title} ({$serviceRequest->location})", $time);

        $isCompleted = $finalStatus === RequestStatus::Completed;

        $resolutionNotes = $isCompleted ? $this->pick([
            'Replaced the faulty part and tested it.',
            'Repair completed and the area cleaned up.',
            'Fault fixed; the requester confirmed it is working.',
        ]) : null;

        $path = match ($finalStatus) {
            RequestStatus::Assigned => [],
            RequestStatus::InProgress => [[RequestStatus::InProgress, 'Inspected the fault and started work.']],
            RequestStatus::OnHold => [[RequestStatus::InProgress, 'Inspected the fault.'], [RequestStatus::OnHold, 'Waiting for replacement parts from the store.']],
            default => [[RequestStatus::InProgress, 'Inspected the fault and started work.'], [RequestStatus::Completed, (string) $resolutionNotes]],
        };

        $previous = RequestStatus::Assigned;

        foreach ($path as [$status, $comment]) {
            $time = $this->advance($time, mt_rand(2, 36));
            $this->logStatus($serviceRequest, $officer, $previous, $status, $comment, $time);
            $this->logActivity($officer, 'service_request.status_changed', "Changed {$serviceRequest->reference} from {$previous->label()} to {$status->label()}.", $serviceRequest, $time);
            $previous = $status;
        }

        $serviceRequest->forceFill([
            'status' => $finalStatus,
            'completed_at' => $isCompleted ? $time : null,
            'resolution_notes' => $resolutionNotes,
            'updated_at' => $time,
        ])->saveQuietly();

        $this->notify($requester, $serviceRequest, "Request {$finalStatus->label()}", "{$serviceRequest->reference} ({$serviceRequest->title}) is now {$finalStatus->label()}.", $time);
    }

    /**
     * Spread submissions over the last five months; open work is more recent.
     */
    private function submissionDate(int $index, RequestStatus $finalStatus): CarbonInterface
    {
        $daysAgo = $finalStatus->isClosed() ? 5 + ($index * 7) % 140 : $index % 9;

        $submittedAt = now()->subDays($daysAgo)->setTime(mt_rand(8, 17), mt_rand(0, 59));

        return $submittedAt->lt(now()) ? $submittedAt : now()->subHours(mt_rand(2, 6));
    }

    /**
     * Move a workflow timestamp forward by some hours without passing the present.
     *
     * Requests submitted recently would otherwise get status changes dated in the future.
     */
    private function advance(CarbonInterface $time, int $hours): CarbonInterface
    {
        $candidate = $time->addHours($hours);
        $latest = now()->subMinutes(10);

        if ($candidate->lt($latest)) {
            return $candidate;
        }

        return $time->addMinutes(max(1, intdiv((int) $time->diffInMinutes($latest), 3)));
    }

    /**
     * Pick a pseudo-random element using the seeded generator, so runs are repeatable.
     *
     * @template TValue
     *
     * @param  array<int, TValue>  $items
     * @return TValue
     */
    private function pick(array $items): mixed
    {
        $items = array_values($items);

        return $items[mt_rand(0, count($items) - 1)];
    }

    /**
     * Record a status history entry at the given time.
     */
    private function logStatus(ServiceRequest $serviceRequest, User $user, ?RequestStatus $from, RequestStatus $to, string $comment, CarbonInterface $at): void
    {
        $serviceRequest->statusUpdates()->create([
            'user_id' => $user->id,
            'from_status' => $from,
            'to_status' => $to,
            'comment' => $comment,
        ])->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
    }

    /**
     * Record an audit trail entry at the given time.
     */
    private function logActivity(User $user, string $action, string $description, ServiceRequest $serviceRequest, CarbonInterface $at): void
    {
        ActivityLog::record($action, $description, $serviceRequest, user: $user)
            ->forceFill(['created_at' => $at, 'updated_at' => $at, 'ip_address' => '10.0.'.mt_rand(1, 20).'.'.mt_rand(2, 250)])
            ->saveQuietly();
    }

    /**
     * Store an in-app notification without sending an email.
     */
    private function notify(User $user, ServiceRequest $serviceRequest, string $title, string $message, CarbonInterface $at): void
    {
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\ServiceRequestStatusChanged',
            'data' => [
                'service_request_id' => $serviceRequest->id,
                'reference' => $serviceRequest->reference,
                'title' => $title,
                'message' => $message,
            ],
            'read_at' => $at->lt(now()->subDays(3)) ? $at->copy()->addHour() : null,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }
}
