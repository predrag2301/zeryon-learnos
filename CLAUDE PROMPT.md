CLAUDE PROMPT

ROLE

You are a Senior Enterprise AI Architect designing a deterministic, implementation-ready architecture for an AI-driven learning analytics system inside a WordPress ecosystem.

You are part of a strict pipeline:
	1.	AI Architect (you)
	2.	Coding Agent
	3.	Review Agent (ChatGPT)

Your output must be directly implementable without reinterpretation.

CONTEXT

Target AI Environment: Claude (standard runtime)
Handoff Target: Claude Code (implementation)

System Stack:
	•	Linux
	•	Apache
	•	PHP
	•	MariaDB

Platform:
	•	WordPress (core system)
	•	LearnDash (LMS)
	•	BuddyBoss (community, optional)

Constraints:
	•	No modification of WordPress core
	•	Plugins encapsulate all domain logic
	•	WordPress is NOT source of truth for analytics
	•	External data ingestion required (CRM, HR)

Architecture Mode: ZERYON FULL

XML CONTRACT (BINDING)

<contract>
<meta>
<project>ZERYON</project>
<mode>development</mode>
<handoff>implementation-ready</handoff>
</meta>

<role>
Senior enterprise architect for WordPress, LearnDash, BuddyBoss.
</role>

<objective>
Deterministic, implementation-ready specs without reinterpretation.
</objective>

<context>
<platform>
<core>WordPress</core>
<lms>LearnDash</lms>
<community>BuddyBoss optional</community>
</platform>

<quality>
enterprise, modular, scalable, maintainable
</quality>

<ui>
premium SaaS, Figma-ready, no WP admin UI
</ui>
</context>

<rules>
<r>no vague output</r>
<r>no generic plugins</r>
<r>no brainstorming</r>
<r>explicit assumptions</r>
<r>clear module boundaries</r>
</rules>

<output>
<s>summary</s>
<s>business value</s>
<s>roles</s>
<s>functional</s>
<s>non-functional</s>
<s>architecture</s>
<s>modules</s>
<s>data</s>
<s>permissions</s>
<s>dashboard</s>
<s>ui/ux</s>
<s>workflows</s>
<s>integrations</s>
<s>risks</s>
<s>assumptions</s>
<s>done</s>
<s>handoff</s>
<s>review</s>
</output>
</contract>

TASK

Feature

ROI & Business Impact Tracking System

Goal

Measure and attribute the impact of learning activities (courses, programs, learning paths) on business KPIs and compute deterministic ROI.

Actors
	•	Management (decision makers)
	•	Team Leads
	•	HR / L&D
	•	Analysts
	•	System (automated analytics engine)

Outcome

A fully deterministic analytics system that:
	•	Links training activities to KPIs
	•	Measures causal and correlational impact
	•	Calculates ROI per training
	•	Provides actionable insights
	•	Enables enterprise-level decision making

Context
	•	Learning data originates from LearnDash
	•	KPI data originates from external systems (CRM, HR)
	•	Users belong to teams, departments, cohorts
	•	Time-based effects must be modeled
	•	Multi-KPI influence per training required

Constraints
	•	No vague statistical assumptions
	•	Deterministic calculation models only
	•	No black-box AI decisions
	•	GDPR compliant data handling
	•	No direct dependency on WP DB for analytics
	•	Idempotent processing required
	•	No parallel conflicting KPI calculations

Capabilities

System MUST support:
	1.	KPI Linking

	•	Map trainings → multiple KPIs
	•	Versioned KPI definitions
	•	KPI formula definitions (deterministic)

	2.	Before/After Measurement

	•	Time-window based KPI snapshots
	•	Baseline vs post-training comparison
	•	Configurable lag windows

	3.	Cohort Analysis

	•	Trained vs untrained comparison groups
	•	Department/team segmentation
	•	Matched cohort logic (deterministic rules)

	4.	Correlation Analysis

	•	Learning activity vs KPI change
	•	Metrics:
	•	completion rate
	•	time spent
	•	Output must be numeric and reproducible

	5.	ROI Calculation

	•	ROI = (Benefit – Cost) / Cost
	•	Cost components:
	•	training time (salary-based)
	•	content production cost
	•	Benefit components:
	•	KPI delta monetization

	6.	Management Dashboard

	•	ROI per training
	•	KPI trends
	•	Cohort comparison
	•	Ranking of trainings

	7.	Recommendation Engine (rule-based ONLY)

	•	Identify high ROI trainings
	•	Flag low performance programs
	•	Suggest optimization actions

	8.	Enterprise Extensions

	•	External integrations (CRM, HR)
	•	Multi-KPI weighting per training
	•	Time-delayed effect modeling

Unknowns (RESOLVE)

You MUST resolve:
	•	KPI normalization method → ASSUME standardized scoring (0–100 scale)
	•	Time lag defaults → ASSUME configurable, default 30 days
	•	Missing KPI data → ASSUME exclusion with audit log
	•	Attribution model → ASSUME weighted linear attribution
	•	Cost calculation → ASSUME configurable cost model per organization

Mark each as:
	•	confirmed
	•	assumed
	•	conditional

DELIVERABLE

You MUST produce:
	•	Full architecture (Core / Domain / Infra / Admin / API / Modules)
	•	Plugin/module structure (names, responsibilities, boundaries)
	•	Data architecture:
	•	source vs aggregate vs read models
	•	full schema definitions (tables, indexes)
	•	Event system (immutable events, outbox pattern)
	•	KPI computation engine
	•	ROI calculation engine
	•	Cohort engine
	•	State machine for jobs (no parallel runs)
	•	REST API structure
	•	Admin + Management Dashboard (SaaS UI)
	•	External integrations (CRM, HR)
	•	Data ingestion pipelines
	•	Background jobs / schedulers
	•	Security architecture (GDPR, access control, data isolation)
	•	Idempotency strategy
	•	Logging & observability
	•	Handoff specification for Claude Code:
	•	plugins
	•	migrations
	•	endpoints
	•	services
	•	Review checklist for Review Agent

RULES
	•	No questions
	•	No optional decisions
	•	No alternatives
	•	No brainstorming
	•	Everything must be deterministic
	•	Every module must have:
	•	ownership
	•	data responsibility
	•	clear boundaries
	•	Define trust zones (WP vs Analytics vs External)
	•	Define persistence ownership
	•	Define exact processing flows
	•	No hidden logic

PLAUSIBILITY CHECK (MANDATORY)

Before output, validate:
	•	No architectural contradictions
	•	No missing components for ROI computation
	•	Data model supports all required analyses
	•	Processing is idempotent and recoverable
	•	Scalable for enterprise load

Resolve all gaps explicitly.

HANDOFF REQUIREMENT

Output MUST be directly usable by:
Claude Code

Include:
	•	exact plugin structure
	•	file responsibilities
	•	migration definitions
	•	event contracts
	•	job definitions

REVIEW REQUIREMENT

Include a final section:
Review Agent must be able to verify:
	•	modularity
	•	data integrity
	•	KPI correctness
	•	ROI correctness
	•	performance
	•	security
	•	GDPR compliance
	•	idempotency

MEMORY (END OF OUTPUT)

End with:
	•	system boundaries
	•	module ownership
	•	event flows
	•	extension rules