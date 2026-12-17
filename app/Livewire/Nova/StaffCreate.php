<?php

namespace App\Livewire\Nova;

use App\Models\NovaStaffProfile;
use App\Models\User;
use App\Services\NovaStaffManagementService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class StaffCreate extends Component
{
    public int $step = 1;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $novaRole = 'ctv';

    public ?int $managerUserId = null;

    public ?int $recruiterUserId = null;

    public string $staffCode = '';

    public string $status = 'training';

    public bool $confirmed = false;

    public string $formError = '';

    public function render()
    {
        $existingUser = $this->findExistingUser();
        $managerRole = match ($this->novaRole) {
            'ctv' => 'team_lead_ctv',
            'expert' => 'team_lead_expert',
            default => null,
        };

        return view('livewire.nova.staff-create', [
            'existingUser' => $existingUser,
            'existingUserNeedsPasswordSetup' => $existingUser && Hash::check('password', (string) $existingUser->password),
            'managers' => $managerRole
                ? NovaStaffProfile::query()->with('user')->where('nova_role', $managerRole)->where('status', 'active')->orderBy('staff_code')->get()
                : collect(),
            'recruiters' => NovaStaffProfile::query()->with('user')->where('status', 'active')->orderBy('staff_code')->get(),
            'roleLabels' => [
                'team_lead_ctv' => 'TP CTV',
                'ctv' => 'CTV',
                'team_lead_expert' => 'TP CG',
                'expert' => 'CG',
                'consultant' => 'Nhân viên tư vấn',
            ],
        ])->layout('components.layouts.nova', ['title' => 'Thêm nhân sự']);
    }

    public function next(): void
    {
        $this->formError = '';

        if ($this->step === 1) {
            $this->validateIdentity();
            $existing = $this->findExistingUser();
            if ($existing && $existing->novaStaffProfile()->exists()) {
                $this->addError('phone', 'Tài khoản này đã có hồ sơ NOVA.');
                return;
            }

            if (! $existing) {
                $this->validate([
                    'password' => ['required', 'string', 'min:12', 'confirmed'],
                ], [
                    'password.confirmed' => 'Hai lần nhập mật khẩu không trùng nhau.',
                    'password.min' => 'Mật khẩu cần ít nhất 12 ký tự.',
                ]);
            }

            $this->step = 2;
            return;
        }

        if ($this->step === 2) {
            $this->validate(['novaRole' => ['required', Rule::in(['team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'])]]);
            $this->managerUserId = null;
            $this->step = 3;
            return;
        }

        if ($this->step === 3) {
            $this->validate([
                'recruiterUserId' => ['nullable', 'integer', 'exists:users,id'],
                'managerUserId' => ['nullable', 'integer', 'exists:users,id'],
            ]);
            $this->step = 4;
        }
    }

    public function back(): void
    {
        $this->formError = '';
        $this->step = max(1, $this->step - 1);
    }

    public function create(NovaStaffManagementService $service)
    {
        $this->staffCode = mb_strtoupper(trim($this->staffCode));
        $this->validateIdentity();
        $existing = $this->findExistingUser();
        if (! $existing) {
            $this->validate(['password' => ['required', 'string', 'min:12', 'confirmed']]);
        }

        $this->validate([
            'novaRole' => ['required', Rule::in(['team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'])],
            'staffCode' => ['required', 'string', 'max:64', Rule::unique('nova_staff_profiles', 'staff_code')],
            'status' => ['required', Rule::in(['training', 'active'])],
            'managerUserId' => ['nullable', 'integer', 'exists:users,id'],
            'recruiterUserId' => ['nullable', 'integer', 'exists:users,id'],
            'confirmed' => ['accepted'],
        ], [
            'staffCode.unique' => 'Mã nhân viên đã tồn tại.',
            'confirmed.accepted' => 'Hãy xác nhận thông tin trước khi kích hoạt hồ sơ.',
        ]);

        try {
            $service->createStaff(auth()->user(), [
                'name' => trim($this->name),
                'phone' => trim($this->phone),
                'email' => trim($this->email),
                'password' => $existing ? null : $this->password,
                'nova_role' => $this->novaRole,
                'manager_user_id' => $this->managerUserId,
                'recruiter_user_id' => $this->recruiterUserId,
                'staff_code' => mb_strtoupper(trim($this->staffCode)),
                'status' => $this->status,
            ]);
        } catch (ValidationException $exception) {
            $this->formError = $exception->validator->errors()->first();
            return null;
        }

        session()->flash('nova_success', 'Đã tạo hồ sơ nhân sự NOVA.');
        return $this->redirectRoute('nova.staff');
    }

    private function validateIdentity(): void
    {
        $existing = $this->findExistingUser();
        $ignoreUserId = $existing?->id;

        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^([0-9\s\-\+\(\)]*)$/', Rule::unique('users', 'phone')->ignore($ignoreUserId)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreUserId)],
        ], [
            'phone.unique' => 'Số điện thoại đã gắn với một tài khoản khác.',
            'email.unique' => 'Email đã gắn với một tài khoản khác.',
        ]);
    }

    private function findExistingUser(): ?User
    {
        if (trim($this->phone) === '') {
            return null;
        }

        return User::query()->where('phone', trim($this->phone))->first();
    }
}
