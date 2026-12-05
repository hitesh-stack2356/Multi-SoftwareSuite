<?php

namespace App\Controllers\School;

use App\Controllers\Shared;


use CodeIgniter\Exceptions\PageNotFoundException;
use App\Libraries\CompanyStatuses;
use App\Models\Mlm\MlmOperations;
use App\Libraries\SchoolSpreadsheet;

// Fees jama karna aur receipt dikhana.
class Fees extends Shared
{

    // Receipt ko print ya PDF ke liye kholta hai.
    public function printReceipt(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $receipt = $this->recordsQuery($account, 'lms', 'receipts')->where('id', $id)->get()->getRowArray();
        if ($receipt === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $company = $this->documentCompany($account);
        $contact = $this->receiptStudent($account, (string) $receipt['field_student']);
        $schoolDetails = $this->receiptSchoolDetails($account, $receipt, $contact);
        $title = 'Fee Receipt';
        $facts = [
            'Receipt number' => $receipt['field_receipt_number'] ?: $receipt['title'],
            'Student' => $contact['title'] ?? $receipt['field_student'],
            'Father name' => $contact['field_father_s_name'] ?? '',
            'Class / Course' => $receipt['field_course'],
            'Section' => $schoolDetails['section'] ?? '',
            'Roll number' => $schoolDetails['roll_number'] ?? '',
            'Amount paid' => '₹' . number_format((float) $receipt['field_amount'], 2),
            'Payment mode' => $receipt['field_payment_mode'],
            'Payment date' => empty($receipt['field_payment_date']) ? '' : MlmOperations::orderDate($receipt['field_payment_date']),
        ];
        return $this->response->setHeader('Cache-Control', 'no-store')
            ->setBody(view('mlm/school/print_document', compact('company', 'title', 'facts')));
    }

    // Student ki jama fees save karta hai.
    public function collectFee(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $db = db_connect();
        $back = redirect()->to(site_url('mlm/modules/lms/student-courses') . '?view=' . $id)->withCookies();
        $mode = $this->field('payment_mode');
        $date = $this->field('payment_date');
        $amount = $this->field('payment_amount');
        $dueDate = $mode === 'EMI' ? $this->field('payment_due_date') : '';
        $notes = $this->field('payment_notes');
        $request = $this->field('payment_request');
        if (! in_array($mode, ['Full payment', 'EMI'], true) || $date === '' || ! $this->validValue($date, 'date')
            || ! preg_match('/^[a-f0-9]{32}$/D', $request)
            || ($mode === 'EMI' && ! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount))) {
            return $back->with('mlm_error', 'Choose Full payment or EMI and enter a valid date and EMI amount.');
        }
        if (($dueDate !== '' && ! $this->validValue($dueDate, 'date')) || mb_strlen($notes) > 1000) {
            return $back->with('mlm_error', 'Enter a valid EMI due date and keep notes within 1,000 characters.')->withInput();
        }

        $db->transBegin();
        try {
            $enrolment = $db->query('SELECT * FROM lms_student_courses WHERE id = ? AND company_id = ? AND archived = 0 FOR UPDATE',
                [$id, $account['company_id']])->getRowArray();
            if ($enrolment === null) {
                throw PageNotFoundException::forPageNotFound();
            }
            $duplicate = $db->table('lms_fee_collection')->where([
                'company_id' => $account['company_id'], 'enrolment_id' => $id, 'payment_request' => $request,
            ])->get()->getRowArray();
            if ($duplicate !== null) {
                $receipt = $db->table('lms_receipts')->where(['company_id' => $account['company_id'], 'payment_id' => $duplicate['id']])->get()->getRowArray();
                $db->transRollback();
                return $receipt === null ? $back->with('mlm_error', 'Receipt unavailable.')
                    : redirect()->to(site_url('mlm/modules/lms/receipts') . '?view=' . $receipt['id'])->withCookies();
            }
            $summary = $this->feeSummary($account, $enrolment);
            if (empty($enrolment['field_student']) || empty($enrolment['field_course']) || $summary['total'] <= 0) {
                throw new \DomainException('Set the student, course and total fee before collecting payment.');
            }
            $paid = $mode === 'Full payment' ? $summary['balance'] : (int) round((float) $amount * 100);
            if ($paid <= 0 || $paid > $summary['balance']) {
                throw new \DomainException('Enter a positive amount within the outstanding balance.');
            }
            $number = 'LMS-' . strtoupper(substr($request, 0, 16));
            $value = number_format($paid / 100, 2, '.', '');
            $shared = [
                'company_id' => $account['company_id'], 'field_student' => $enrolment['field_student'],
                'field_course' => $enrolment['field_course'], 'field_amount' => $value,
                'field_payment_date' => $date, 'field_payment_mode' => $mode, 'record_status' => 'completed',
                'details' => '[]', 'updated_at' => date('Y-m-d H:i:s'),
            ];
            $db->table('lms_fee_collection')->insert($shared + [
                'title' => $number, 'enrolment_id' => $id, 'payment_request' => $request,
                'field_due_date' => $dueDate === '' ? null : $dueDate, 'field_notes' => $notes,
            ]);
            $paymentId = $db->insertID();
            $receiptNumber = 'RCPT-' . str_pad((string) $paymentId, 8, '0', STR_PAD_LEFT);
            $db->table('lms_receipts')->insert($shared + ['title' => $receiptNumber, 'field_receipt_number' => $receiptNumber, 'payment_id' => $paymentId]);
            $receiptId = $db->insertID();
            $this->recordsQuery($account, 'lms', 'student-courses')->where('id', $id)
                ->update(['field_total_fee' => number_format($summary['tuition'] / 100, 2, '.', '')]);
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new \DomainException('Payment could not be saved.');
            }
            return redirect()->to(site_url('mlm/modules/lms/receipts') . '?view=' . $receiptId)->withCookies()
                ->with('mlm_success', 'Payment recorded and receipt created.');
        } catch (\DomainException $error) {
            $db->transRollback();
            return $back->with('mlm_error', $error->getMessage());
        } catch (\Throwable $error) {
            $db->transRollback();
            throw $error;
        }
    }

    // Fees ke note badal kar save karta hai.
    public function updateFeeNotes(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $records = $this->recordsQuery($account, 'lms', 'fee-collection')->where(['id' => $id, 'archived' => 0]);
        $payment = $records->get(1, 0, false)->getRowArray();
        if ($payment === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $mode = trim($this->field('payment_mode'));
        $course = trim($this->field('payment_course'));
        $date = $mode === 'EMI' ? $this->field('payment_due_date') : '';
        $notes = $this->field('payment_notes');
        $back = redirect()->to(site_url('mlm/modules/lms/fee-collection') . '?view=' . $id)->withCookies();
        if (! in_array($mode, ['Full payment', 'EMI'], true) || $course === '' || mb_strlen($course) > 250
            || ($date !== '' && ! $this->validValue($date, 'date')) || mb_strlen($notes) > 1000) {
            return $back->with('mlm_error', 'Enter a valid due date and keep notes within 1,000 characters.')->withInput();
        }
        $this->recordsQuery($account, 'lms', 'fee-collection')->where(['id' => $id, 'archived' => 0])
            ->update(['field_payment_mode' => $mode, 'field_course' => $course, 'field_notes' => $notes, 'field_due_date' => $date ?: null, 'updated_at' => date('Y-m-d H:i:s')]);
        return $back->with('mlm_success', 'Payment details saved.');
    }

    // Receipt bhejne ki jaankari save karta hai.
    public function markReceiptSent(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $where = ['id' => $id, 'archived' => 0];
        if ($this->recordsQuery($account, 'lms', 'receipts')->where($where)->countAllResults() !== 1) {
            throw PageNotFoundException::forPageNotFound();
        }
        // Hinglish: pehli baar bhejne par sent_at set hota hai, har baar WhatsApp share par count badhta hai.
        $this->recordsQuery($account, 'lms', 'receipts')->where($where)
            ->set('whatsapp_send_count', 'COALESCE(whatsapp_send_count, 0) + 1', false)
            ->set('sent_at', date('Y-m-d H:i:s'))
            ->update();
        return redirect()->to(site_url('mlm/modules/lms/receipts') . '?view=' . $id)->withCookies()
            ->with('mlm_success', 'Receipt marked as sent.');
    }
}
