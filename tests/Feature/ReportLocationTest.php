<?php

use Illuminate\Http\UploadedFile;

function validReportAssessmentAnswers(): array
{
    return [
        'hazard_condition' => 1,
        'affected_individuals' => 0,
        'trapped' => 'no',
        'evacuation' => 'no',
        'medical' => 'no',
    ];
}

test('reports cannot be submitted with a location on water', function () {
    $response = $this->post(route('report.store'), array_merge(validReportAssessmentAnswers(), [
        'hazard_type_id' => 1,
        'description' => 'Water location test',
        'latitude' => 13.41,
        'longitude' => 121.25,
        'landmark' => 'Near Bucayao Central School',
        'photo' => UploadedFile::fake()->image('proof.jpg'),
    ]));

    $response->assertSessionHasErrors([
        'latitude' => 'The incident location must be on land within Calapan City.',
    ]);
});

test('reports require a nearest landmark', function () {
    $response = $this->post(route('report.store'), array_merge(validReportAssessmentAnswers(), [
        'hazard_type_id' => 1,
        'description' => 'Missing landmark test',
        'latitude' => 13.411,
        'longitude' => 121.18,
        'photo' => UploadedFile::fake()->image('proof.jpg'),
    ]));

    $response->assertSessionHasErrors(['landmark']);
});

test('reports require photo evidence', function () {
    $response = $this->post(route('report.store'), array_merge(validReportAssessmentAnswers(), [
        'hazard_type_id' => 1,
        'description' => 'Missing evidence test',
        'latitude' => 13.411,
        'longitude' => 121.18,
        'landmark' => 'Near Bucayao Central School',
    ]));

    $response->assertSessionHasErrors(['photo']);
});

test('reports require valid structured assessment answers', function () {
    $response = $this->post(route('report.store'), [
        'hazard_type_id' => 1,
        'description' => 'Invalid assessment test',
        'latitude' => 13.411,
        'longitude' => 121.18,
        'landmark' => 'Near Bucayao Central School',
        'photo' => UploadedFile::fake()->image('proof.jpg'),
        'hazard_condition' => 5,
        'affected_individuals' => -1,
        'trapped' => 'sometimes',
        'evacuation' => 'no',
        'medical' => 'no',
    ]);

    $response->assertSessionHasErrors([
        'hazard_condition',
        'affected_individuals',
        'trapped',
    ]);
});

test('citizens cannot submit a severity level to override the scored assessment', function () {
    $response = $this->post(route('report.store'), array_merge(validReportAssessmentAnswers(), [
        'hazard_type_id' => 1,
        'severity_id' => 4,
        'description' => 'Severity override test',
        'latitude' => 13.411,
        'longitude' => 121.18,
        'landmark' => 'Near Bucayao Central School',
        'photo' => UploadedFile::fake()->image('proof.jpg'),
    ]));

    $response->assertSessionHasErrors([
        'severity_id' => 'The severity id field is prohibited.',
    ]);
});
