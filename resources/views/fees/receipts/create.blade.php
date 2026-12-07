@extends('layouts.admin')

@section('title', 'Collect Fee')

@section('content')

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Collect Fee</h4>
            <small class="text-muted">
                Select a student and collect outstanding fees.
            </small>
        </div>

        <a href="{{ route('fee-receipts.index') }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Fee Receipts
        </a>
    </div>


    <form method="POST"
          action="{{ route('fee-receipts.store') }}"
          id="receiptForm">

        @csrf


        {{-- STUDENT INFORMATION --}}
        <div class="card shadow-sm mb-4">

            <div class="card-header bg-light">
                <strong>
                    <i class="bi bi-person"></i>
                    Student Information
                </strong>
            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-3">

                        <label class="form-label">
                            Academic Year
                            <span class="text-danger">*</span>
                        </label>
                        
                        <select name="academic_year_id"
                                id="academic_year_id"
                                class="form-select"
                                required>

                            <option value="">
                                Select Academic Year
                            </option>
                            
                            @foreach($academicYears as $year)

                                <option value="{{ $year->id }}"
                                    {{ old('academic_year_id') == $year->id ? 'selected' : '' }}>

                                    {{ $year->name }}

                                </option>

                            @endforeach

                        </select>

                    </div>


                    <div class="col-9">
                        <label for="student_live_search" class="form-label">Search Student by Name / Admission No.</label>
                        <div class="position-relative">
                            <input id="student_live_search" type="search" class="form-control" autocomplete="off" placeholder="Select academic year first" disabled aria-controls="student_search_results" aria-describedby="student_search_status">
                            <div id="student_search_results" class="list-group position-absolute w-100 shadow bg-white" style="display:none;z-index:1050;max-height:280px;overflow-y:auto" hidden></div>
                        </div>
                        <small id="student_search_status" class="text-muted" aria-live="polite"></small>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Class <span class="text-danger">*</span></label>
                        <select id="class_selector" class="form-select" required disabled>
                            <option value="">Select Academic Year First</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Section <span class="text-danger">*</span></label>
                        <select id="section_selector" class="form-select" required disabled>
                            <option value="">Select Class First</option>
                        </select>
                    </div>

                    <div class="col-md-3">

                        <label class="form-label">
                            Student
                            <span class="text-danger">*</span>
                        </label>

                        <select id="student_selector"
                                class="form-select"
                                disabled>

                            <option value="">
                                Select Academic Year First
                            </option>

                        </select>

                        <input type="hidden"
                               name="student_id"
                               id="student_id">

                        <input type="hidden"
                               name="student_enrollment_id"
                               id="student_enrollment_id">

                    </div>


                    <div class="col-md-3">

                        <label class="form-label">
                            Payment Date
                            <span class="text-danger">*</span>
                        </label>

                        <input type="date"
                               name="payment_date"
                               class="form-control"
                               value="{{ old('payment_date', date('Y-m-d')) }}"
                               required>

                    </div>

                </div>

            </div>
        </div>


        @if($onDemandHeads->isNotEmpty())
        <div class="card shadow-sm mb-4"><div class="card-header"><strong>Add On-Demand Fee</strong></div>
        <div class="card-body"><div class="row g-2 align-items-end">
        <div class="col-md-3"><label for="odHead">Fee Head</label><select id="odHead" class="form-select"><option value="">Select</option>@foreach($onDemandHeads as $head)<option value="{{ $head->id }}">{{ $head->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label for="odAmount">Amount</label><input id="odAmount" type="number" min="0.01" step="0.01" class="form-control"></div>
        <div class="col-md-5"><label for="odDescription">Description</label><input id="odDescription" maxlength="100" class="form-control" placeholder="e.g. Winter uniform"></div>
        <div class="col-md-2"><button type="button" id="odAdd" class="btn btn-primary">Add Fee</button></div>
        </div><div id="odMessage" role="status" class="mt-2"></div></div></div>
        @endif
        {{-- OUTSTANDING DUES --}}
        <div class="card shadow-sm mb-4">

            <div class="card-header d-flex justify-content-between align-items-center">

                <strong>
                    <i class="bi bi-receipt"></i>
                    Outstanding Fees
                </strong>

                <button type="button"
                        id="payFullButton"
                        class="btn btn-sm btn-outline-success"
                        disabled>
                    Pay Full Outstanding
                </button>

            </div>


            <div class="card-body p-0">

                <div class="table-responsive">

                    <table class="table table-bordered table-hover mb-0 align-middle">

                        <thead class="table-light">

                            <tr>
                                <th><input type="checkbox" id="selectAllDues" aria-label="Select all dues"></th>
                                <th>Fee Component</th>
                                <th>Installment</th>
                                <th>Due Date</th>

                                <th class="text-end">
                                    Payable
                                </th>

                                <th class="text-end">
                                    Paid
                                </th>

                                <th class="text-end">
                                    Balance
                                </th>

                                <th width="140">Concession</th>
                                <th width="170">
                                    Pay Now
                                </th>
                            </tr>

                        </thead>

                        <tbody id="duesBody">

                            <tr>
                                <td colspan="9"
                                    class="text-center text-muted py-4">

                                    Select academic year and student.

                                </td>
                            </tr>

                        </tbody>

                        <tfoot>

                            <tr class="table-light">

                                <th colspan="6"
                                    class="text-end">

                                    Total Outstanding

                                </th>

                                <th class="text-end"
                                    id="totalOutstanding">

                                    ₹0.00

                                </th>

                                <th></th><th></th>

                            </tr>


                            <tr class="table-success">

                                <th colspan="8"
                                    class="text-end">

                                    Amount Receiving (Concession: <span id="concessionTotal">₹0.00</span>)

                                </th>

                                <th>
                                    <strong id="receivingTotal">
                                        ₹0.00
                                    </strong>
                                </th>

                            </tr>

                        </tfoot>

                    </table>

                </div>

            </div>
        </div>


        {{-- PAYMENT INFORMATION --}}
        <div class="card shadow-sm mb-4">

            <div class="card-header bg-light">

                <strong>
                    <i class="bi bi-credit-card"></i>
                    Payment Information
                </strong>

            </div>


            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-4">

                        <label class="form-label">
                            Payment Mode
                            <span class="text-danger">*</span>
                        </label>

                        <select name="payment_mode_id"
                                id="payment_mode_id"
                                class="form-select"
                                required>

                            <option value="">
                                Select Payment Mode
                            </option>

                            @foreach($paymentModes as $mode)

                                <option value="{{ $mode->id }}"
                                        data-type="{{ $mode->mode_type }}"
                                        data-reference="{{ $mode->requires_reference }}"
                                        data-bank="{{ $mode->requires_bank }}"
                                        data-instrument-date="{{ $mode->requires_instrument_date }}">

                                    {{ $mode->name }}

                                </option>

                            @endforeach

                        </select>

                    </div>


                    <div class="col-md-4">

                        <label class="form-label">
                            School Account
                        </label>

                        <select name="school_account_id"
                                class="form-select">

                            <option value="">
                                Select Account
                            </option>

                            @foreach($schoolAccounts as $account)

                                <option value="{{ $account->id }}">

                                    {{ $account->account_name }}

                                    @if($account->account_number)
                                        -
                                        {{ $account->account_number }}
                                    @endif

                                </option>

                            @endforeach

                        </select>

                    </div>


                    <div class="col-md-4 payment-reference"
                         style="display:none;">

                        <label class="form-label">
                            Transaction / Reference No.
                        </label>

                        <input type="text"
                               name="transaction_no"
                               class="form-control"
                               maxlength="100">

                    </div>


                    <div class="col-md-4 payment-bank"
                         style="display:none;">

                        <label class="form-label">
                            Bank Name
                        </label>

                        <input type="text"
                               name="bank_name"
                               class="form-control"
                               maxlength="150">

                    </div>


                    <div class="col-md-4 cheque-fields"
                         style="display:none;">

                        <label class="form-label">
                            Cheque / DD Number
                        </label>

                        <input type="text"
                               name="cheque_no"
                               class="form-control"
                               maxlength="100">

                    </div>


                    <div class="col-md-4 instrument-date"
                         style="display:none;">

                        <label class="form-label">
                            Cheque / DD Date
                        </label>

                        <input type="date"
                               name="cheque_date"
                               class="form-control">

                    </div>


                    <div class="col-12">

                        <label class="form-label">
                            Remarks
                        </label>

                        <textarea name="remarks"
                                  rows="3"
                                  class="form-control"
                                  maxlength="2000">{{ old('remarks') }}</textarea>

                    </div>

                </div>

            </div>
        </div>


        <div class="d-flex justify-content-end gap-2 mb-4">

            <a href="{{ route('fee-receipts.index') }}"
               class="btn btn-light">
                Cancel
            </a>

            <button type="submit"
                    id="submitReceipt"
                    class="btn btn-success">

                <i class="bi bi-cash-coin"></i>
                Collect Fee & Generate Receipt

            </button>

        </div>

    </form>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const year = document.getElementById('academic_year_id');
    const student = document.getElementById('student_selector');
    const classSelector = document.getElementById('class_selector');
    const sectionSelector = document.getElementById('section_selector');
    let enrolledStudents = [];
    let studentRequestId = 0;
    let duesRequestId = 0;
    const search = document.getElementById('student_live_search');
    const results = document.getElementById('student_search_results');
    const searchStatus = document.getElementById('student_search_status');
    function closeSearch() { results.hidden = true; results.style.display = "none"; results.replaceChildren(); }
    function renderSearch() {
        closeSearch();
        const term = search.value.trim().toLowerCase();
        if (term.length < 2) { searchStatus.textContent = 'Type at least two characters.'; return; }
        const matches = enrolledStudents.filter(row => row.class_id != null && row.section_id != null &&
            [row.student_name, row.admission_no].some(v => String(v || '').toLowerCase().includes(term)));
        searchStatus.textContent = matches.length ? `${Math.min(matches.length, 20)} of ${matches.length} matching students` : 'No matching students.';
        matches.slice(0,20).forEach(row => {
            const button = document.createElement('button');
            button.type = 'button'; button.className = 'list-group-item list-group-item-action';
            const name = document.createElement('strong'); name.textContent = `${row.student_name} — ${row.admission_no || ''}`;
            const detail = document.createElement('small'); detail.className = 'd-block text-muted'; detail.textContent = `Class ${row.class_name} / Section ${row.section_name}`;
            button.append(name,detail);
            button.addEventListener('click', () => {
                classSelector.value = String(row.class_id);
                classSelector.dispatchEvent(new Event('change'));
                sectionSelector.value = String(row.section_id);
                sectionSelector.dispatchEvent(new Event('change'));
                student.value = String(row.enrollment_id);
                student.dispatchEvent(new Event('change'));
                closeSearch(); searchStatus.textContent = 'Student selected.';
            });
            results.append(button);
        });
        results.hidden = !matches.length; results.style.display = matches.length ? "flex" : "none";
    }
    search.addEventListener('input', renderSearch);
    search.addEventListener('focus', renderSearch);
    search.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeSearch();
        if (e.key === 'ArrowDown' && !results.hidden) { e.preventDefault(); results.querySelector('button')?.focus(); }
        if (e.key === 'Enter') e.preventDefault();
    });
    document.addEventListener('click', e => { if (e.target !== search && !results.contains(e.target)) closeSearch(); });

    const studentId = document.getElementById('student_id');
    const enrollmentId = document.getElementById('student_enrollment_id');

    const duesBody = document.getElementById('duesBody');
    const payFullButton = document.getElementById('payFullButton');

    const paymentMode = document.getElementById('payment_mode_id');


    const odAdd = document.getElementById('odAdd');
    let odPending = null;
    if (odAdd) odAdd.addEventListener('click', async () => {
        const msg = document.getElementById('odMessage');
        const payload = {academic_year_id:year.value, student_id:studentId.value, student_enrollment_id:enrollmentId.value,
            fee_head_id:document.getElementById('odHead').value, amount:document.getElementById('odAmount').value,
            description:document.getElementById('odDescription').value.trim()};
        if (Object.values(payload).some(v=>!v) || Number(payload.amount)<=0) {msg.textContent='Select a student, fee head, positive amount and description.'; return;}
        if (!confirm('Create a separate payable fee demand? Existing payment selections will be reset.')) return;
        const signature = JSON.stringify(payload);
        if (!odPending || odPending.signature !== signature) odPending = {signature,key:crypto.randomUUID()};
        payload.key=odPending.key;
        odAdd.disabled=true;
        try {
            const response=await fetch(@json(route('fee-receipts.on-demand')), {method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('#receiptForm input[name="_token"]').value},body:JSON.stringify(payload)});
            const result=await response.json();
            if (!response.ok) throw new Error(result.message || 'Unable to add fee');
            odPending=null;
            document.getElementById('odAmount').value=''; document.getElementById('odDescription').value='';
            msg.textContent=result.message; await loadDues();
        } catch(error) {msg.textContent=error.message+' — retry unchanged details if the result is uncertain.';}
        finally {odAdd.disabled=false;}
    });
    function money(value) {
        return '₹' + Number(value || 0).toLocaleString(
            'en-IN',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );
    }


    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value || '';
        return div.innerHTML;
    }


    /*
    |--------------------------------------------------------------------------
    | LOAD STUDENTS
    |--------------------------------------------------------------------------
    */

    function setOptions(select, placeholder, items) {
        select.innerHTML = '';
        select.add(new Option(placeholder, ''));
        items.forEach(item => select.add(new Option(item.label, String(item.value))));
        select.disabled = items.length === 0;
    }

    function clearStudentSelection() {
        studentId.value = '';
        enrollmentId.value = '';
        search.value = ''; closeSearch(); searchStatus.textContent = '';
        setOptions(student, 'Select Student', []);
        resetDues();
    }

    function uniqueOptions(rows, idKey, nameKey) {
        const map = new Map();
        rows.forEach(row => {
            if (row[idKey] !== null && row[idKey] !== undefined && row[idKey] !== '') {
                map.set(String(row[idKey]), row[nameKey] || String(row[idKey]));
            }
        });
        return Array.from(map, ([value, label]) => ({value, label}))
            .sort((a, b) => a.label.localeCompare(b.label, undefined, {numeric: true}));
    }

    year.addEventListener('change', loadStudents);

    async function loadStudents() {
        const requestId = ++studentRequestId;
        enrolledStudents = [];
        search.disabled = true;
        search.placeholder = year.value ? 'Loading students...' : 'Select academic year first';
        clearStudentSelection();
        setOptions(classSelector, year.value ? 'Loading Classes...' : 'Select Academic Year First', []);
        setOptions(sectionSelector, 'Select Class First', []);
        if (!year.value) return;

        try {
            const response = await fetch(
                "{{ route('fee-receipts.students') }}" + '?' + new URLSearchParams({
                    academic_year_id: year.value
                }),
                {headers: {'Accept': 'application/json'}}
            );
            if (!response.ok) throw new Error('Unable to load students');
            const rows = await response.json();
            if (requestId !== studentRequestId) return;
            enrolledStudents = rows;
            search.disabled = false;
            search.placeholder = 'Type student name or admission number';
            setOptions(classSelector, 'Select Class', uniqueOptions(rows, 'class_id', 'class_name'));
        } catch (error) {
            if (requestId !== studentRequestId) return;
            setOptions(classSelector, 'Unable to load classes', []);
            search.placeholder = 'Unable to load students';
            console.error(error);
        }
    }

    classSelector.addEventListener('change', function () {
        clearStudentSelection();
        const rows = enrolledStudents.filter(row => String(row.class_id) === classSelector.value);
        setOptions(sectionSelector, 'Select Section', uniqueOptions(rows, 'section_id', 'section_name'));
    });

    sectionSelector.addEventListener('change', function () {
        clearStudentSelection();
        if (!classSelector.value || !sectionSelector.value) return;
        const rows = enrolledStudents.filter(row =>
            String(row.class_id) === classSelector.value &&
            String(row.section_id) === sectionSelector.value
        );
        const options = rows.map(row => ({
            value: row.enrollment_id,
            label: (row.student_name || '-') +
                (row.admission_no ? ' - ' + row.admission_no : '')
        })).sort((a, b) => a.label.localeCompare(b.label));
        setOptions(student, 'Select Student', options);
    });

    student.addEventListener('change', function () {
        const row = enrolledStudents.find(item => String(item.enrollment_id) === student.value);
        studentId.value = row ? row.student_id : '';
        enrollmentId.value = row ? row.enrollment_id : '';
        search.value = row ? `${row.student_name} — ${row.admission_no || ''}` : '';
        closeSearch(); searchStatus.textContent = row ? 'Student selected.' : '';
        loadDues();
    });

    if (year.value) loadStudents();

    /*
    |--------------------------------------------------------------------------
    | LOAD DUES
    |--------------------------------------------------------------------------
    */

    async function loadDues() {

        resetDues();
        const requestId = duesRequestId;


        if (
            !year.value
            ||
            !studentId.value
            ||
            !enrollmentId.value
        ) {
            return;
        }


        duesBody.innerHTML = `
            <tr>
                <td colspan="9"
                    class="text-center py-4">
                    Loading outstanding fees...
                </td>
            </tr>
        `;


        const params =
            new URLSearchParams({

                academic_year_id:
                    year.value,

                student_id:
                    studentId.value,

                student_enrollment_id:
                    enrollmentId.value
            });


        try {

            const response = await fetch(
                "{{ route('fee-receipts.dues') }}"
                + '?'
                + params.toString(),
                {
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );


            if (!response.ok) {
                throw new Error('Unable to load dues.');
            }


            const rows = await response.json();
            if (requestId !== duesRequestId) return;

            if (!rows.length) {

                duesBody.innerHTML = `
                    <tr>
                        <td colspan="9"
                            class="text-center text-success py-4">

                            No outstanding fees found.

                        </td>
                    </tr>
                `;

                return;
            }


            duesBody.innerHTML = '';

            let outstanding = 0;


            rows.forEach(function(row) {

                outstanding +=
                    Number(row.balance_amount);


                const tr =
                    document.createElement('tr');


                tr.innerHTML = `
                    <td><input type="checkbox" class="due-select" aria-label="Select installment"></td>

                    <td>
                        ${escapeHtml(row.fee_head)}
                        ${row.is_transport ? '<span class="badge bg-success ms-1">Transport</span>' : ''}
                    </td>

                    <td>
                        ${escapeHtml(row.installment)}
                    </td>

                    <td>
                        ${escapeHtml(row.due_date || '-')}
                    </td>

                    <td class="text-end">
                        ${money(row.payable_amount)}
                    </td>

                    <td class="text-end">
                        ${money(row.paid_amount)}
                    </td>

                    <td class="text-end fw-semibold">
                        ${money(row.balance_amount)}
                    </td>

                    <td><input type="number" name="concessions[${row.id}]" class="form-control form-control-sm concession-input" min="0" max="${row.max_concession}" step="0.01" @unless(auth()->user()->hasAnyRole(['Super Admin', 'Accounts'])) disabled @endunless></td>
                    <td>

                        <input type="number"
                               name="payments[${row.id}]"
                               class="form-control form-control-sm payment-input"
                               min="0"
                               max="${row.balance_amount}"
                               step="0.01"
                               value=""
                               data-balance="${row.balance_amount}">

                    </td>
                `;


                duesBody.appendChild(tr);
            });


            document.getElementById(
                'totalOutstanding'
            ).textContent =
                money(outstanding);


            duesBody.querySelectorAll('tr').forEach(tr => {
                const check = tr.querySelector('.due-select');
                const discount = tr.querySelector('.concession-input');
                const payment = tr.querySelector('.payment-input');
                check.addEventListener('change', () => {
                    if (!check.checked) { discount.value = ''; payment.value = ''; }
                    else payment.value = (Number(payment.dataset.balance) - Number(discount.value || 0)).toFixed(2);
                    calculateReceiving();
                });
                discount.addEventListener('input', () => {
                    const value = Math.max(0, Math.min(Number(discount.max), Number(discount.value || 0)));
                    if (Number(discount.value) !== value) discount.value = value.toFixed(2);
                    check.checked = true;
                    payment.value = (Number(payment.dataset.balance) - value).toFixed(2);
                    calculateReceiving();
                });
                payment.addEventListener('input', () => { check.checked = Number(payment.value) > 0; calculateReceiving(); });
            });

            payFullButton.disabled = false;

        } catch (error) {
            if (requestId !== duesRequestId) return;

            duesBody.innerHTML = `
                <tr>
                    <td colspan="9"
                        class="text-center text-danger py-4">

                        Unable to load outstanding fees.

                    </td>
                </tr>
            `;

            console.error(error);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | PAY FULL
    |--------------------------------------------------------------------------
    */

    function selectAllDues(checked) {
        duesBody.querySelectorAll('.due-select').forEach(check => {
            check.checked = checked;
            check.dispatchEvent(new Event('change'));
        });
    }
    document.getElementById('selectAllDues').addEventListener('change', e => selectAllDues(e.target.checked));
    payFullButton.addEventListener('click', () => selectAllDues(true));

    function calculateReceiving() {
        let total = 0, concessions = 0;
        const checks = [...duesBody.querySelectorAll('.due-select')];
        checks.forEach(check => {
            const tr = check.closest('tr');
            const input = tr.querySelector('.payment-input');
            const discount = Number(tr.querySelector('.concession-input').value || 0);
            const balance = Number(input.dataset.balance);
            input.readOnly = discount > 0;
            if (discount > 0) input.value = (balance - discount).toFixed(2);
            else if (Number(input.value) > balance) input.value = balance.toFixed(2);
            else if (Number(input.value) < 0) input.value = '';
            total += Number(input.value || 0);
            concessions += discount;
        });
        const all = document.getElementById('selectAllDues');
        all.checked = checks.length > 0 && checks.every(c => c.checked);
        all.indeterminate = checks.some(c => c.checked) && !all.checked;
        document.getElementById('receivingTotal').textContent = money(total);
        document.getElementById('concessionTotal').textContent = money(concessions);
    }

    function resetDues() {
        ++duesRequestId;
        document.getElementById("selectAllDues").checked = false;
        document.getElementById("selectAllDues").indeterminate = false;
        document.getElementById("concessionTotal").textContent = money(0);

        duesBody.innerHTML = `
            <tr>
                <td colspan="9"
                    class="text-center text-muted py-4">

                    Select academic year and student.

                </td>
            </tr>
        `;


        document.getElementById(
            'totalOutstanding'
        ).textContent =
            money(0);


        document.getElementById(
            'receivingTotal'
        ).textContent =
            money(0);


        payFullButton.disabled = true;
    }


    /*
    |--------------------------------------------------------------------------
    | PAYMENT MODE
    |--------------------------------------------------------------------------
    */

    paymentMode.addEventListener(
        'change',
        updatePaymentFields
    );


    function updatePaymentFields() {

        const option =
            paymentMode.options[
                paymentMode.selectedIndex
            ];


        document
            .querySelectorAll(
                '.payment-reference, .payment-bank, .cheque-fields, .instrument-date'
            )
            .forEach(function(element) {

                element.style.display = 'none';

            });


        if (!option || !option.value) {
            return;
        }


        const type =
            option.dataset.type || '';

        const requiresReference =
            option.dataset.reference == '1';

        const requiresBank =
            option.dataset.bank == '1';

        const requiresDate =
            option.dataset.instrumentDate == '1';


        if (requiresReference) {

            document.querySelector(
                '.payment-reference'
            ).style.display = '';

        }


        if (requiresBank) {

            document.querySelector(
                '.payment-bank'
            ).style.display = '';

        }


        if (
            type === 'cheque'
            ||
            type === 'dd'
        ) {

            document.querySelector(
                '.cheque-fields'
            ).style.display = '';

        }


        if (requiresDate) {

            document.querySelector(
                '.instrument-date'
            ).style.display = '';

        }
    }


    /*
    |--------------------------------------------------------------------------
    | SUBMIT
    |--------------------------------------------------------------------------
    */

    document
        .getElementById('receiptForm')
        .addEventListener(
            'submit',
            function(event) {

                if (
                    !studentId.value
                    ||
                    !enrollmentId.value
                ) {

                    event.preventDefault();

                    alert(
                        'Please select a student.'
                    );

                    return;
                }


                let total = 0;


                document
                    .querySelectorAll('.payment-input')
                    .forEach(function(input) {

                        total +=
                            Number(
                                input.value || 0
                            );
                    });


                if (total <= 0) {

                    event.preventDefault();

                    alert(
                        'Please enter at least one payment amount.'
                    );

                    return;
                }


                if (
                    !confirm(
                        'Collect '
                        + money(total)
                        + ' and generate the fee receipt?'
                    )
                ) {

                    event.preventDefault();
                }
            }
        );

});
</script>

@endsection