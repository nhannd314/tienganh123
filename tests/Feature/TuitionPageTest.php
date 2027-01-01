<?php

use App\Enums\BankTransactionStatus;
use App\Models\BankTransaction;
use App\Models\Classroom;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('is for admins only', function () {
    $this->get('/hoc-phi')->assertRedirect(route('login'));
    $this->put('/hoc-phi')->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())->get('/hoc-phi')->assertForbidden();
    $this->put('/hoc-phi')->assertForbidden();

    $this->actingAs(User::factory()->admin()->create())->get('/hoc-phi')->assertOk();
});

it('lists the learners of each class with what they paid this month and the two before it', function () {
    $this->travelTo('2026-03-31');
    $classroom = Classroom::factory()->create(['name' => 'Lớp A']);
    $student = User::factory()->create(['name' => 'Học Sinh A', 'classroom_id' => $classroom->id]);

    foreach (['2025-12-01' => 99000, '2026-01-01' => 111000, '2026-02-01' => 222000, '2026-03-01' => 333000] as $month => $amount) {
        TuitionPayment::factory()->for($student)->create(['month' => $month, 'amount' => $amount]);
    }

    $this->actingAs(User::factory()->admin()->create())->get('/hoc-phi')
        ->assertOk()
        ->assertSeeInOrder(['2 tháng trước (01/2026)', 'Tháng trước (02/2026)', 'Tháng này (03/2026)', '111.000đ', '222.000đ', '333.000đ'])
        ->assertSee('Lớp A')
        ->assertSee('Học Sinh A')
        ->assertDontSee('99.000đ');
});

it('saves and changes the payment of a month, 0 meaning not paid', function () {
    $this->travelTo('2026-03-11');
    $student = User::factory()->create(['classroom_id' => Classroom::factory()->create()->id]);
    $data = ['user_id' => $student->id, 'month' => '2026-03', 'amount' => 500000, 'note' => ' Tiền mặt '];

    $this->actingAs(User::factory()->admin()->create())->put('/hoc-phi', $data)->assertRedirect(route('admin.tuition.index'));
    $this->put('/hoc-phi', [...$data, 'amount' => 600000]);

    expect(TuitionPayment::query()->sole())
        ->amount->toBe(600000)
        ->note->toBe('Tiền mặt')
        ->month->toDateString()->toBe('2026-03-01')
        ->paid_on->toDateString()->toBe('2026-03-11');

    $this->put('/hoc-phi', [...$data, 'paid_on' => '2026-03-05']);
    $this->get('/hoc-phi')->assertSee('Ngày đóng: 05/03/2026');

    // Left empty, it goes back to the day the record was created.
    $this->travel(3)->days();
    $this->put('/hoc-phi', [...$data, 'paid_on' => '']);

    expect(TuitionPayment::query()->sole()->paid_on->toDateString())->toBe('2026-03-11');

    $this->put('/hoc-phi', [...$data, 'amount' => 0, 'note' => 'Xin khất']);

    expect(TuitionPayment::query()->sole())->amount->toBe(0);
    $this->get('/hoc-phi')->assertSeeInOrder(['Chưa đóng', 'Xin khất'])->assertSee('0/');

    $this->put('/hoc-phi', [...$data, 'amount' => 0, 'note' => ''])->assertSessionHasNoErrors();

    expect(TuitionPayment::query()->count())->toBe(0);
});

it('shows the status above the table of the month just saved, which is marked to scroll to', function () {
    $this->travelTo('2026-03-11');
    $classroom = Classroom::factory()->create(['name' => 'Lớp B']);
    Classroom::factory()->create(['name' => 'Lớp A']);
    $student = User::factory()->create(['classroom_id' => $classroom->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->put('/hoc-phi', ['user_id' => $student->id, 'month' => '2026-02', 'amount' => 500000])
        ->assertSessionHas('saved_cell', $student->id.'|2026-02');

    $this->get('/hoc-phi')
        ->assertSeeInOrder(['Lớp A', 'Lớp B', 'Đã lưu học phí.', '<table', 'data-tuition-saved'], false);
});

it('rejects a month that is not shown and a missing amount', function () {
    $this->travelTo('2026-03-11');
    $student = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put('/hoc-phi', ['user_id' => $student->id, 'month' => '2025-12', 'amount' => ''])
        ->assertSessionHasErrors(['month', 'amount']);

    expect(TuitionPayment::query()->count())->toBe(0);
});

it('links the tuition page in the footer for admins only', function () {
    $this->get(route('courses.index'))->assertDontSee(route('admin.tuition.index'), false);

    $this->actingAs(User::factory()->admin()->create())->get(route('courses.index'))->assertSee(route('admin.tuition.index'), false);
});

describe('approving a pending transfer', function () {
    function pendingTransfer(User $user, string $date = '2026-03-05 09:00:00', int $amount = 1500000): BankTransaction
    {
        return BankTransaction::factory()->create([
            'status' => BankTransactionStatus::TuitionPending,
            'user_id' => $user->id,
            'amount' => $amount,
            'transaction_date' => $date,
        ]);
    }

    it('adds the transfer to the month of the tuition, dated the day of the transfer', function () {
        $this->travelTo('2026-03-11');
        $student = User::factory()->create(['classroom_id' => Classroom::factory()->create()->id]);
        $transfer = pendingTransfer($student);

        $this->actingAs(User::factory()->admin()->create())->get('/hoc-phi')
            ->assertSee('data-month="2026-02"', false);

        $this->post(route('admin.tuition.approve', $transfer), ['user_id' => $student->id, 'month' => '2026-02'])
            ->assertRedirect(route('admin.tuition.index'))
            ->assertSessionHas('status')
            ->assertSessionHas('saved_cell', $student->id.'|2026-02');

        expect(TuitionPayment::query()->sole())
            ->user_id->toBe($student->id)
            ->amount->toBe(1500000)
            ->month->toDateString()->toBe('2026-02-01')
            ->paid_on->toDateString()->toBe('2026-03-05')
            ->and($transfer->fresh()->status)->toBe(BankTransactionStatus::TuitionApproved);

        $this->get('/hoc-phi')->assertDontSee('Giao dịch chờ duyệt');
    });

    it('can approve for another user and month, and adds to what was already paid', function () {
        $this->travelTo('2026-03-11');
        $matched = User::factory()->create();
        $other = User::factory()->create();
        TuitionPayment::factory()->for($other)->create(['month' => '2026-03-01', 'amount' => 500000]);
        $transfer = pendingTransfer($matched, amount: 700000);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.tuition.approve', $transfer), ['user_id' => $other->id, 'month' => '2026-03']);

        expect(TuitionPayment::query()->sole()->amount)->toBe(1200000)
            ->and($transfer->fresh()->user_id)->toBe($other->id);
    });

    it('approves a transfer only once, and only for a shown month', function () {
        $this->travelTo('2026-03-11');
        $student = User::factory()->create();
        $transfer = pendingTransfer($student);
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.tuition.approve', $transfer), ['user_id' => $student->id, 'month' => '2025-12'])->assertSessionHasErrors('month');
        $this->post(route('admin.tuition.approve', $transfer), ['user_id' => $student->id, 'month' => '2026-03']);
        $this->post(route('admin.tuition.approve', $transfer), ['user_id' => $student->id, 'month' => '2026-03'])->assertSessionHas('error');

        expect(TuitionPayment::query()->sole()->amount)->toBe(1500000);
    });

    it('dismisses a wrongly matched transfer without adding any tuition', function () {
        $transfer = pendingTransfer(User::factory()->create());
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.tuition.dismiss', $transfer))->assertRedirect(route('admin.tuition.index'))->assertSessionHas('status');
        $this->post(route('admin.tuition.dismiss', $transfer))->assertSessionHas('error');

        expect($transfer->fresh()->status)->toBe(BankTransactionStatus::Ignored)
            ->and(TuitionPayment::query()->count())->toBe(0);

        $this->post(route('admin.tuition.approve', $transfer), ['user_id' => $transfer->user_id, 'month' => now()->format('Y-m')])->assertSessionHas('error');
        expect(TuitionPayment::query()->count())->toBe(0);
    });

    it('is for admins only', function () {
        $transfer = pendingTransfer(User::factory()->create());

        $this->post(route('admin.tuition.approve', $transfer))->assertRedirect(route('login'));
        $this->post(route('admin.tuition.dismiss', $transfer))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post(route('admin.tuition.dismiss', $transfer))->assertForbidden();
    });
});
