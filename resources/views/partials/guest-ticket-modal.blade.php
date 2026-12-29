@php
    try {
        $guestBranches = \App\Models\Branch::where('status', 'active')->orderBy('name')->get();
        $guestCategories = \App\Models\Category::where('status', 'active')->orderBy('name')->get();
    } catch (\Throwable $e) {
        // Never let a problem here stop people from signing in.
        report($e);
        $guestBranches = collect();
        $guestCategories = collect();
    }

    $guestBag = $errors->getBag('guestTicket');
    $sentTicket = session('guest_ticket');
    $limitHit = (bool) session('guest_limit');
    $dailyLimit = \App\Http\Controllers\GuestTicketController::DAILY_LIMIT;
    $helpPhone = $helpDesk['help_phone'] ?? null;
@endphp

<div class="modal fade" id="guestTicketModal" tabindex="-1" aria-labelledby="guestTicketTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content guest-modal">

            <div class="modal-header guest-modal-header">
                <div class="d-flex align-items-center gap-3">
                    <i class="bi bi-ticket-perforated fs-3"></i>
                    <div>
                        <h5 class="modal-title mb-0" id="guestTicketTitle">New Support Ticket</h5>
                        <div class="small opacity-75">No account needed. Tell us what is wrong and IT will contact you.</div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            @if ($sentTicket)
                {{-- ===== Success ===== --}}
                <div class="modal-body">
                    <div class="guest-success">
                        <div class="check"><i class="bi bi-check-circle-fill"></i></div>
                        <h5 class="mb-1">Your request was sent</h5>
                        <div class="text-muted">Your ticket number is</div>
                        <div class="guest-ticket-number">{{ $sentTicket }}</div>
                        <p class="text-muted mb-0">
                            We sent a confirmation to your email. The IT team will contact you on the phone number you gave.
                            Please keep this number.
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-login px-4" data-bs-dismiss="modal">Close</button>
                </div>
            @elseif ($limitHit)
                {{-- ===== Daily limit reached ===== --}}
                <div class="modal-body">
                    <div class="guest-success">
                        <div class="check text-warning"><i class="bi bi-exclamation-circle-fill"></i></div>
                        <h5 class="mb-1">You have reached the daily limit of {{ $dailyLimit }} requests</h5>
                        <p class="text-muted mb-0">
                            You cannot send more requests from this device for now. Please try again tomorrow
                            @if (filled($helpPhone))
                                or call the help desk on <strong>{{ $helpPhone }}</strong>.
                            @else
                                or call the help desk.
                            @endif
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-login px-4" data-bs-dismiss="modal">Close</button>
                </div>
            @else
                {{-- ===== Form (same layout as the employee's New Support Ticket page) ===== --}}
                <div class="modal-body">
                    @if ($guestBag->any())
                        <div class="alert alert-danger d-flex align-items-start py-2" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2 mt-1"></i>
                            <div>Please check the highlighted fields and try again.</div>
                        </div>
                    @endif


<form method="POST" action="{{ route('guest.tickets.store') }}" id="guestTicketForm" enctype="multipart/form-data">
                    @csrf

                        {{-- Hidden trap for bots. Real people never see or fill it. --}}
                        <div class="hp-field" aria-hidden="true">
                            <label>Leave this field empty
                                <input type="text" name="website" tabindex="-1" autocomplete="off">
                            </label>
                        </div>

                        <div class="row g-3">
                            {{-- Only guests are asked who they are --}}
                            <div class="col-md-6">
                                <label for="guest_name" class="form-label">Your name</label>
                                <input id="guest_name" type="text" name="guest_name" value="{{ old('guest_name') }}"
                                       class="form-control @error('guest_name', 'guestTicket') is-invalid @enderror"
                                       maxlength="100" autocomplete="name" required>
                                @error('guest_name', 'guestTicket') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="guest_email" class="form-label">Your email</label>
                                <input id="guest_email" type="email" name="guest_email" value="{{ old('guest_email') }}"
                                       class="form-control @error('guest_email', 'guestTicket') is-invalid @enderror"
                                       maxlength="150" autocomplete="email" required>
                                @error('guest_email', 'guestTicket') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label for="guest_title" class="form-label">Title</label>
                                <input id="guest_title" type="text" name="title" value="{{ old('title') }}"
                                       class="form-control @error('title', 'guestTicket') is-invalid @enderror"
                                       placeholder="Short summary, e.g. Printer not working" maxlength="150" required>
                                @error('title', 'guestTicket') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="guest_branch" class="form-label">Branch</label>
                                <select id="guest_branch" name="branch_id"
                                        class="form-select @error('branch_id', 'guestTicket') is-invalid @enderror" required>
                                    <option value="">Select branch</option>
                                    @foreach ($guestBranches as $b)
                                        <option value="{{ $b->id }}" @selected((string) old('branch_id') === (string) $b->id)>
                                            {{ $b->name }} ({{ $b->code }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text">Where is the problem?</div>
                                @error('branch_id', 'guestTicket') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="guest_phone" class="form-label">Contact phone</label>
                                <input id="guest_phone" type="tel" name="contact_phone" value="{{ old('contact_phone') }}"
                                       class="form-control @error('contact_phone', 'guestTicket') is-invalid @enderror"
                                       placeholder="e.g. 98XXXXXXXX" maxlength="20" autocomplete="tel" required>
                                <div class="form-text">The technician will call you on this number.</div>
                                @error('contact_phone', 'guestTicket') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="guest_category" class="form-label">Category</label>
                                <select id="guest_category" name="category_id"
                                        class="form-select @error('category_id', 'guestTicket') is-invalid @enderror" required>
                                    <option value="">Select category</option>
                                    @foreach ($guestCategories as $c)
                                        <option value="{{ $c->id }}" @selected((string) old('category_id') === (string) $c->id)>
                                            {{ $c->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id', 'guestTicket') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="guest_priority" class="form-label">How urgent is it?</label>
                                <select id="guest_priority" name="priority"
                                        class="form-select @error('priority', 'guestTicket') is-invalid @enderror" required>
                                    @foreach (\App\Enums\TicketPriority::cases() as $p)
                                        <option value="{{ $p->value }}" @selected(old('priority', 'medium') === $p->value)>
                                            {{ $p->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('priority', 'guestTicket') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label for="guest_description" class="form-label">Description</label>
                                <textarea id="guest_description" name="description" rows="5" maxlength="5000"
                                          class="form-control @error('description', 'guestTicket') is-invalid @enderror"
                                          placeholder="Describe the problem. What happened? Any error message?" required>{{ old('description') }}</textarea>
                                @error('description', 'guestTicket') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </form>
                </div>

<div class="col-12">
@include('partials.image-upload', ['bag' => 'guestTicket', 'formId' => 'guestTicketForm'])    
</div>


                <div class="modal-footer justify-content-start">
                    <button type="submit" form="guestTicketForm" id="guestSubmit" class="btn btn-login px-4">
                        <span class="spinner-border spinner-border-sm me-2 d-none" aria-hidden="true"></span>
                        <span class="label">Submit Ticket</span>
                    </button>
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
window.addEventListener('load', function () {
    @if ($sentTicket || $limitHit || $guestBag->any())
        // Re-open the modal to show the ticket number, the limit message or the errors.
        var link = document.getElementById('raiseTicketLink');
        if (link) { link.click(); }
    @endif

    var form = document.getElementById('guestTicketForm');
    var button = document.getElementById('guestSubmit');

    if (form && button) {
        // Stop double clicks while the request is being sent.
        form.addEventListener('submit', function () {
            button.disabled = true;
            button.querySelector('.spinner-border').classList.remove('d-none');
            button.querySelector('.label').textContent = 'Sending...';
        });

        // If the user comes back with the browser Back button, reset the button.
        window.addEventListener('pageshow', function () {
            button.disabled = false;
            button.querySelector('.spinner-border').classList.add('d-none');
            button.querySelector('.label').textContent = 'Submit Ticket';
        });
    }
});
</script>