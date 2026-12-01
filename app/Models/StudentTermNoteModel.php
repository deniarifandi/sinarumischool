<?php
namespace App\Models;
use CodeIgniter\Model;

class StudentTermNoteModel extends Model
{
    protected $table         = 'student_term_notes';
    protected $allowedFields = ['student_id', 'term_id', 'note', 'note_en'];
    protected $useTimestamps = true;
}