<?php


namespace App\Services;


use App\Repositories\EvaluationRepository;

class EvaluationService
{
    protected $evaluationRepository;

    public function __construct(EvaluationRepository $evaluationRepository)
    {
        $this->evaluationRepository = $evaluationRepository;
    }

    public function addEvaluation(array $data)
    {

            return $this->evaluationRepository->addEvaluation($data);

    }

  /*  public function average($id)
    {
        return $this->evaluationRepository->average($id);
    }*/
    public function updateEvaluation(array $data, $id)
    {
        $evaluation = $this->evaluationRepository->getById($id);

        $isOwner = $this->evaluationRepository->isOwner($evaluation);

        if ($isOwner) {

            $EvaluationUpdateData = [];
            if (isset($data['credibility_rating'])) $EvaluationUpdateData['credibility_rating'] = $data['credibility_rating'];
            if (isset($data['service_quality_rating'])) $EvaluationUpdateData['service_quality_rating'] = $data['service_quality_rating'];
            if (isset($data['recommendation'])) $EvaluationUpdateData['recommendation'] = $data['recommendation'];

            if (!empty($EvaluationUpdateData)) {
                $this->evaluationRepository->update($evaluation, $EvaluationUpdateData);
            }
            return $this->evaluationRepository->getById($id);

        }  else return false;

    }

    public function deleteEvaluation($id)
    {
        $evaluation = $this->evaluationRepository->getById($id);

        $isOwner = $this->evaluationRepository->isOwner($evaluation);
        if ($isOwner) {
            return $this->evaluationRepository->delete($evaluation);
        }
        return false;
    }

    public function getAllEvaluation()
    {
        return $this->evaluationRepository->getAll();
    }

    public function getEvaluation()
    {
        return $this->evaluationRepository->fetch();
    }


}
