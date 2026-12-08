<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Level;
use App\Models\User;
use App\Notifications\AnnouncementNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mensajes del administrador a estudiantes y teachers, generales, por nivel
 * o a personas específicas (parte 16.1 del plan de mejoras).
 */
class AnnouncementController extends Controller
{
    /**
     * Matrículas en curso: los estudiantes de un nivel son los que lo están
     * cursando.
     *
     * @var list<string>
     */
    private const ONGOING_STATUSES = ['pendiente', 'activa', 'en_recuperacion', 'extendida'];

    public function index(): Response
    {
        return Inertia::render('Announcements/Index', [
            'audiences' => Announcement::AUDIENCES,
            'levels' => Level::query()->with('course:id,name')->inRouteOrder()->get(['id', 'name', 'course_id']),
            'people' => User::role(['estudiante', 'profesor'])
                ->where('is_active', true)
                ->with('roles:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'email'])
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->hasRole('profesor') ? 'Teacher' : 'Estudiante',
                ]),
            'announcements' => Announcement::query()
                ->with(['createdBy:id,name', 'level:id,name'])
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn (Announcement $announcement) => [
                    'id' => $announcement->id,
                    'title' => $announcement->title,
                    'body' => $announcement->body,
                    'audience' => Announcement::AUDIENCES[$announcement->audience] ?? $announcement->audience,
                    'level' => $announcement->level?->name,
                    'send_email' => $announcement->send_email,
                    'recipients_count' => $announcement->recipients_count,
                    'created_by' => $announcement->createdBy?->name,
                    'created_at' => $announcement->created_at->format('Y-m-d H:i'),
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'audience' => ['required', Rule::in(array_keys(Announcement::AUDIENCES))],
            'level_id' => ['nullable', 'required_if:audience,nivel', 'exists:levels,id'],
            'user_ids' => ['nullable', 'required_if:audience,personas', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'send_email' => ['boolean'],
        ], [
            'level_id.required_if' => 'Elige el nivel.',
            'user_ids.required_if' => 'Elige al menos una persona.',
        ], ['title' => 'asunto', 'body' => 'mensaje', 'audience' => 'destinatarios']);

        $recipients = $this->recipients($validated);

        if ($recipients->isEmpty()) {
            throw ValidationException::withMessages(['audience' => 'No hay usuarios activos con acceso a la plataforma para estos destinatarios.']);
        }

        $announcement = Announcement::create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'audience' => $validated['audience'],
            'level_id' => $validated['audience'] === 'nivel' ? $validated['level_id'] : null,
            'send_email' => $request->boolean('send_email'),
            'recipients_count' => $recipients->count(),
            'created_by_id' => $request->user()->id,
        ]);

        Notification::send($recipients, new AnnouncementNotification($announcement));

        return back()->with('success', "Mensaje enviado a {$recipients->count()} ".($recipients->count() === 1 ? 'persona' : 'personas').'.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return Collection<int, User>
     */
    private function recipients(array $validated): Collection
    {
        $query = User::query()->where('is_active', true);

        return match ($validated['audience']) {
            'estudiantes' => $query->role('estudiante')->get(),
            'docentes' => $query->role('profesor')->get(),
            'todos' => $query->role(['estudiante', 'profesor'])->get(),
            'nivel' => $query->role('estudiante')
                ->whereHas('student.enrollments', fn ($enrollments) => $enrollments
                    ->where('level_id', $validated['level_id'])
                    ->whereIn('status', self::ONGOING_STATUSES))
                ->get(),
            'personas' => $query->role(['estudiante', 'profesor'])->whereKey($validated['user_ids'])->get(),
        };
    }
}
