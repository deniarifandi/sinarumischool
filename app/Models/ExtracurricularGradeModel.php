<?php
namespace App\Models;
use CodeIgniter\Model;

class ExtracurricularGradeModel extends Model
{
    protected $table         = 'extracurricular_grades';
    protected $allowedFields = ['extracurricular_id', 'student_id', 'term_id', 'grade'];
    protected $useTimestamps = true;
}