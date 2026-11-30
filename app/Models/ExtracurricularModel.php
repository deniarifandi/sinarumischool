<?php
namespace App\Models;
use CodeIgniter\Model;

class ExtracurricularModel extends Model
{
    protected $table         = 'extracurriculars';
    protected $allowedFields = ['division_id', 'name', 'description', 'is_active'];
    protected $useTimestamps = true;
}