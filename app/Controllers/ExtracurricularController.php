<?php
namespace App\Controllers;

use App\Models\ExtracurricularModel;

class ExtracurricularController extends BaseController
{
    protected $extracurricularModel;

    public function __construct()
    {
        $this->extracurricularModel = new ExtracurricularModel();
    }

    public function index()
    {
        $divisionId = $this->request->getGet('division');

        $model = $this->extracurricularModel;

        if ($divisionId) {
            $model = $model->where('division_id', $divisionId);
        }

        $extracurriculars = $model
            ->orderBy('name', 'ASC')
            ->findAll();

        $divisions = (new \App\Models\DivisionModel())
            ->orderBy('division_name', 'ASC')
            ->findAll();

        return view('extracurricular/index', [
            'extracurriculars' => $extracurriculars,
            'divisions'        => $divisions,
            'divisionId'       => $divisionId,
        ]);
    }

    public function create()
    {
        $data = [
            'division_id' => $this->request->getPost('division_id'),
            'name'        => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ];

        if (!$data['division_id'] || $data['name'] === '') {
            session()->setFlashdata('error', 'Nama extracurricular wajib diisi.');
            return redirect()->back()->withInput();
        }

        $this->extracurricularModel->insert($data);
        session()->setFlashdata('success', 'Extracurricular berhasil ditambahkan.');
        return redirect()->to(base_url('extracurricular?division=' . (int) $data['division_id']));
    }

    public function update($id)
    {
        $extracurricular = $this->extracurricularModel->find($id);
        if (!$extracurricular) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException();
        }

        $data = [
            'name'        => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ];

        if ($data['name'] === '') {
            session()->setFlashdata('error', 'Nama extracurricular wajib diisi.');
            return redirect()->back()->withInput();
        }

        $this->extracurricularModel->update($id, $data);
        session()->setFlashdata('success', 'Extracurricular berhasil diperbarui.');
        return redirect()->to(base_url('extracurricular?division=' . (int) $extracurricular['division_id']));
    }

    public function delete($id)
    {
        $extracurricular = $this->extracurricularModel->find($id);
        if (!$extracurricular) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException();
        }

        $divisionId = $extracurricular['division_id'];

        $this->extracurricularModel->delete($id);
        session()->setFlashdata('success', 'Extracurricular berhasil dihapus.');
        return redirect()->to(base_url('extracurricular?division=' . (int) $divisionId));
    }
}