<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $totalQuestions = Question::count();
        $totalSubjects = Question::distinct('subject')->count('subject');
        $totalTopics = Question::distinct('topic')->count('topic');
        
        return view('home', compact('totalQuestions', 'totalSubjects', 'totalTopics'));
    }
} 