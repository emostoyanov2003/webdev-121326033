<?php
namespace App\Services;

final class CourseLearningService
{
    public function lectures():array
    {return json_decode(file_get_contents(resource_path('data/course_lectures.json')),true,512,JSON_THROW_ON_ERROR);}
    public function find(int $number):?array
    {
        foreach($this->lectures() as $lecture)if($lecture['number']===$number)return $lecture;
        return null;
    }
}
