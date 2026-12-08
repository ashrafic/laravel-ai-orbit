<?php

use Ashrafic\AiOrbit\Services\AgentRegistry;
use Illuminate\Support\Collection;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasSkills;
use Laravel\Ai\Promptable;
use Laravel\Ai\Skills\Skill;
use Laravel\Ai\Tools\LoadSkill;

it('returns empty collection when no agents exist', function () {
    $registry = app(AgentRegistry::class);

    $agents = $registry->all();

    expect($agents)->toBeInstanceOf(Collection::class);
    expect($agents)->toHaveCount(0);
});

it('handles non-existent directories gracefully', function () {
    config()->set('ai-orbit.agent_directories', ['/nonexistent/path']);

    $registry = app(AgentRegistry::class);
    $agents = $registry->all();

    expect($agents)->toHaveCount(0);
});

it('returns null for non-existent agent class', function () {
    $registry = app(AgentRegistry::class);

    $result = $registry->find('NonExistent\\Agent');

    expect($result)->toBeNull();
});

it('lists the skill loading tool for agents with skills', function () {
    $agent = new class implements Agent, HasSkills
    {
        use Promptable;

        public function instructions(): string
        {
            return 'Be concise.';
        }

        public function skills(): iterable
        {
            return [new Skill('refunds', 'How to refund an order', 'Refund it.')];
        }
    };

    $tools = app(AgentRegistry::class)->find($agent::class)['tools'];

    expect($tools)->toHaveCount(1)
        ->and($tools[0]['class'])->toBe(LoadSkill::class)
        ->and($tools[0]['description'])->toContain('refunds: How to refund an order');
})->skip(fn () => ! interface_exists(HasSkills::class), 'Requires a laravel/ai version with skills');
