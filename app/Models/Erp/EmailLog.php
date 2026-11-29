<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Payment Reporters: a record of every receipt and document emailed to clients. */
class EmailLog extends Model
{
    protected $table = 'erp_email_logs';

    protected $fillable = [
        'kind',
        'client_id',
        'payment_id',
        'document_id',
        'recipient',
        'subject',
        'status',
        'error',
        'sent_by',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function sender()
    {
        return $this->belongsTo(Staff::class, 'sent_by');
    }

    /**
     * Send a mailable to a client and log the attempt. Returns true when sent;
     * on failure the error is reported, logged here, and false is returned.
     */
    public static function send(Mailable $mail, string $to, array $context): bool
    {
        $subject = (clone $mail)->build()->subject ?? class_basename($mail);

        try {
            Mail::to($to)->send($mail);
            $status = 'sent';
            $error = null;
        } catch (\Throwable $e) {
            report($e);
            $status = 'failed';
            $error = Str::limit($e->getMessage(), 250);
        }

        self::create([
            ...$context,
            'recipient' => $to,
            'subject' => $subject,
            'status' => $status,
            'error' => $error,
            'sent_by' => Auth::guard('erp')->id(),
        ]);

        return $status === 'sent';
    }
}
