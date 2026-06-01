<?php

use yii\helpers\Url;
use yii\helpers\Html;

/** @var yii\web\View $this */

$this->title = 'Admin Dashboard';
$user = Yii::$app->user->identity;
?>
<div class="site-index">

    <!-- Profile Summary Card -->
    <div class="admin-card d-flex flex-column flex-md-row align-items-center gap-4">
        <img src="<?= $user->avatar ? Html::encode($user->avatar) : 'https://ui-avatars.com/api/?name='.urlencode($user->username).'&background=007bff&color=fff' ?>" 
             class="rounded-circle shadow-sm" style="width: 120px; height: 120px; object-fit: cover;">
        
        <div class="flex-grow-1 text-center text-md-start">
            <h3 class="fw-bold m-0 text-dark mb-2"><?= Html::encode($user->username) ?></h3>
            
            <p class="text-muted mb-0 d-flex align-items-center justify-content-center justify-content-md-start gap-1">
                <span class="material-symbols-outlined fs-5">location_on</span>
                <?= Html::encode($user->email) ?> &nbsp;|&nbsp; Joined date: <?= date('d F, Y', $user->created_at) ?> &nbsp;|&nbsp; Role: Admin
            </p>
        </div>
    </div>

    <!-- Metrics Row -->
    <div class="row">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="admin-card d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-2">Total Users</h6>
                    <h3 class="fw-bold m-0 text-dark"><?= $totalUsers ?></h3>
                </div>
                <div class="icon-circle bg-concept-blue-light text-concept-blue">
                    <span class="material-symbols-outlined">visibility</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="admin-card d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-2">Total Courses</h6>
                    <h3 class="fw-bold m-0 text-dark"><?= $totalCourses ?></h3>
                </div>
                <div class="icon-circle bg-concept-purple-light text-concept-purple">
                    <span class="material-symbols-outlined">person</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="admin-card d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-2">Total Words</h6>
                    <h3 class="fw-bold m-0 text-dark"><?= $totalWords ?></h3>
                </div>
                <div class="icon-circle bg-concept-red-light text-concept-red">
                    <span class="material-symbols-outlined">handshake</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="admin-card d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-2">Total Enrollments</h6>
                    <h3 class="fw-bold m-0 text-dark"><?= $totalEnrollments ?></h3>
                </div>
                <div class="icon-circle bg-concept-yellow-light text-concept-yellow">
                    <span class="material-symbols-outlined">payments</span>
                </div>
            </div>
        </div>
    </div>



</div>
