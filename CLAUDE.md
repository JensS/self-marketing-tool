# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**Self Marketing Analysis Tool** - A Laravel 12-based business intelligence platform for freelance advertising directors and creative professionals. Unlike typical social media dashboards focused on vanity metrics, this tool ruthlessly focuses on **business outcomes**: which marketing efforts generate actual paid work.

**Core Philosophy**: "Turn visibility into revenue" - Every feature must answer: "Does this help book more projects?"

## Technology Stack

- **Framework**: Laravel 12.x
- **PHP Version**: 8.3+ (currently using 8.4 in Docker)
- **Database**: PostgreSQL 16 (local Docker instance)
- **Frontend**: Laravel Blade + Alpine.js + Tailwind CSS
- **Queue System**: Redis (for background jobs)
- **Scheduler**: Laravel Scheduler (for automated data collection)
- **Development Environment**: Laravel Sail (Docker-based)
- **Key APIs**: YouTube Data API v3, OpenAI/Anthropic Claude API
- **Data Visualization**: Chart.js or ApexCharts

## Essential Commands

### Development Setup

```bash
# Start the Docker environment
./vendor/bin/sail up -d

# Install frontend dependencies
./vendor/bin/sail npm install

# Build frontend assets
./vendor/bin/sail npm run dev

# Build for production
./vendor/bin/sail npm run build

# Run migrations
./vendor/bin/sail artisan migrate

# Seed the database (if seeders exist)
./vendor/bin/sail artisan db:seed

# Stop the Docker environment
./vendor/bin/sail down
```

### Database Operations

```bash
# Create a new migration
./vendor/bin/sail artisan make:migration create_table_name

# Rollback last migration
./vendor/bin/sail artisan migrate:rollback

# Fresh migration (drop all tables and re-migrate)
./vendor/bin/sail artisan migrate:fresh

# Fresh migration with seeding
./vendor/bin/sail artisan migrate:fresh --seed
```

### Queue & Scheduler

```bash
# Run queue worker
./vendor/bin/sail artisan queue:work

# Run queue worker with restart on code changes
./vendor/bin/sail artisan queue:work --tries=3

# Run scheduled tasks manually (for testing)
./vendor/bin/sail artisan schedule:run

# List scheduled tasks
./vendor/bin/sail artisan schedule:list

# Clear failed jobs
./vendor/bin/sail artisan queue:flush
```

### Testing

```bash
# Run all tests
./vendor/bin/sail test

# Run specific test file
./vendor/bin/sail test tests/Feature/ExampleTest.php

# Run tests with coverage
./vendor/bin/sail test --coverage

# Run Laravel Pint (code formatting)
./vendor/bin/sail pint

# Run Pint with dry-run
./vendor/bin/sail pint --test
```

### Artisan Commands

```bash
# Create a new controller
./vendor/bin/sail artisan make:controller ControllerName

# Create a new model with migration
./vendor/bin/sail artisan make:model ModelName -m

# Create a new service
./vendor/bin/sail artisan make:class Services/ServiceName

# Create a new job
./vendor/bin/sail artisan make:job JobName

# Create a new command
./vendor/bin/sail artisan make:command CommandName

# Clear all caches
./vendor/bin/sail artisan optimize:clear

# Cache config and routes (production)
./vendor/bin/sail artisan optimize
```

## Architecture Overview

### Database Schema Structure

The database consists of 15+ core tables organized around four main pillars:

1. **Platform Connections** (`platforms`, `metrics`, `content_items`, `content_metrics`)
   - Stores credentials for Instagram, YouTube, newsletters, websites, CRM
   - Tracks platform-level metrics over time
   - Archives all published content with performance data

2. **Business Intelligence** (`leads`, `projects`, `client_relationships`)
   - Full lead tracking with attribution to source platform, content, and portfolio items
   - Project management linked to leads
   - Client lifetime value and repeat business tracking
   - **Critical**: Every lead must be attributed to understand what marketing drives revenue

3. **Portfolio Performance** (`portfolio_items`, `portfolio_item_metrics`)
   - Track which portfolio pieces generate inquiries and projects
   - ROI calculation: project value vs. production cost
   - **The Secret Weapon**: Know which work actually books more work

4. **AI & Automation** (`ai_insights`, `todos`, `user_positioning`)
   - AI-generated insights focused on business outcomes
   - User todos + AI-suggested todos
   - Positioning analysis and recommendation engine

5. **Competitive Intelligence** (`competitors`, `competitor_metrics`, `competitor_content`)
   - Track competitor performance and content strategy
   - AI analysis of what works for competitors

### Service Layer Architecture

Services are organized in `app/Services/` by domain:

- **Instagram/** - Instagram CSV import (safe approach) & optional scraper (risky)
- **YouTube/** - YouTube Data API v3 integration
- **AI/** - OpenAI/Anthropic integration for insights and todo generation
- **Analytics/** - Business metric calculations, ROI analysis, portfolio performance

### Key Design Patterns

1. **Attribution is Everything**: Every lead, inquiry, and project must track its source:
   - Which platform? (Instagram, YouTube, website, etc.)
   - Which content item prompted it?
   - Which portfolio piece sealed the deal?

2. **Business Outcomes Over Vanity Metrics**:
   - A post with 100 likes that generates 2 leads is MORE valuable than 10K likes with zero leads
   - Always calculate: time invested → leads generated → projects won → revenue

3. **AI Must Be Actionable**:
   - Don't generate vague insights like "Your engagement is up"
   - Generate specific todos: "Follow up with Audi inquiry (14 days overdue)"
   - Focus on: What should I do next to grow my business?

4. **Safe Instagram Strategy**:
   - **PRIMARY**: Manual CSV export from Instagram Insights (100% safe)
   - **SECONDARY**: Optional authenticated scraper with CLEAR warnings about ban risk
   - Never auto-enable the scraper - it must be opt-in with acknowledgment of risks

## Critical Implementation Notes

### Platform Credentials - Architecture

**Single Source of Truth**: All platform credentials are managed through the web UI at `/platforms`.

- Credentials are stored **encrypted in the database** (via the `platforms` table)
- Each platform connection stores its own credentials securely
- Supports multiple accounts per platform type (e.g., multiple Instagram accounts, YouTube channels)
- No need to configure platform credentials in `.env` - everything is in the database
- The `credentials` column uses Laravel's encrypted cast for security

**How to connect a platform:**
1. Go to `/platforms` in the web UI
2. Click "Connect Platform"
3. Select platform type, give it a name
4. Enter credentials (API keys, access tokens, usernames, etc.)
5. Credentials are automatically encrypted and stored

### Instagram Integration - IMPORTANT

**DO NOT** build an aggressive Instagram scraper without explicit user acknowledgment. The spec provides three strategies:

1. **Strategy 1 (RECOMMENDED)**: Manual CSV upload
   - User exports Instagram Insights monthly
   - Tool parses and processes the CSV
   - 100% compliant with Instagram ToS
   - Zero risk of account ban

2. **Strategy 2 (OPTIONAL)**: Authenticated scraper
   - Only enable with `INSTAGRAM_SCRAPER_ENABLED=true`
   - Requires expensive residential proxy ($50-200/month)
   - Daily sync frequency (NOT hourly)
   - Conservative rate limiting (5s between requests)
   - Auto-disable on rate limiting detected

3. **Strategy 3 (PAID)**: Third-party APIs
   - Documentation only - user must subscribe separately

### YouTube Integration

Use the official YouTube Data API v3:
- Free quota: 10,000 units/day
- Sync daily for new videos, weekly for historical data
- Service: `App\Services\YouTube\YouTubeService`

### AI Insights Generation

**System prompt must emphasize**:
```
Focus ONLY on insights that drive business outcomes: lead generation,
client acquisition, revenue growth, and positioning. Ignore vanity metrics
like followers or likes unless they directly correlate with business results.
```

**Insight types**:
- `performance_alert`: Business metrics dropping
- `business_opportunity`: Pattern detected for lead generation
- `positioning_alert`: Content misaligned with desired clients
- `optimization_tip`: Time ROI improvements
- `trend_detection`: Industry or competitor trends

### Queue Jobs Structure

All background jobs in `app/Jobs/`:
- `SyncYouTubeDataJob` - Runs daily at 3 AM
- `SyncInstagramDataJob` - Runs daily (if enabled)
- `GenerateAITodosJob` - Runs daily
- `WeeklyAIAnalysisJob` - Runs Monday 6 AM
- `GenerateWeeklyReportJob` - Runs Monday 6 AM
- `SyncCompetitorDataJob` - Runs weekly

### Scheduled Tasks Configuration

In `app/Console/Kernel.php`:
- Hourly: High-priority notifications
- Daily (3 AM): Data syncing
- Weekly (Monday 6 AM): Reports and analysis
- Monthly (1st, 6 AM): Comprehensive reports

## Environment Configuration

### Required Environment Variables

```bash
# Local PostgreSQL (Docker)
DB_CONNECTION=pgsql
DB_HOST=pgsql
DB_PORT=5432
DB_DATABASE=self_marketing_tool
DB_USERNAME=sail
DB_PASSWORD=password

# Redis (for queues and cache)
REDIS_HOST=redis
REDIS_PORT=6379
QUEUE_CONNECTION=redis
CACHE_STORE=redis

# AI (Choose one)
OPENAI_API_KEY=sk-your-key
# OR
ANTHROPIC_API_KEY=sk-ant-your-key

# Email (for reports)
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your_email
MAIL_PASSWORD=your_password

# NOTE: Platform credentials (YouTube, Instagram, etc.) are configured
# through the web UI at /platforms, not in .env
```

### PostgreSQL Connection Notes

- Database runs in **local Docker container** (defined in compose.yaml)
- No SSL required for local development
- Standard PostgreSQL port 5432
- Database name: `self_marketing_tool`
- Default credentials: sail/password (configurable via .env)

## File Structure

```
app/
├── Console/
│   └── Kernel.php                    # Scheduled tasks
├── Http/
│   ├── Controllers/
│   │   ├── DashboardController.php  # Business health overview
│   │   ├── PortfolioController.php  # Portfolio performance tracking
│   │   ├── LeadController.php       # Lead management with attribution
│   │   ├── ClientController.php     # Client relationship tracking
│   │   ├── TodoController.php       # User & AI todos
│   │   └── InsightController.php    # AI insights
│   └── Middleware/
├── Models/
│   ├── User.php
│   ├── Platform.php
│   ├── ContentItem.php
│   ├── Lead.php
│   ├── Project.php
│   ├── PortfolioItem.php
│   ├── ClientRelationship.php
│   ├── Todo.php
│   ├── AIInsight.php
│   └── Competitor.php
├── Services/
│   ├── Instagram/
│   │   ├── InstagramCsvImporter.php      # PRIMARY method
│   │   └── InstagramScraperService.php   # OPTIONAL risky method
│   ├── YouTube/
│   │   └── YouTubeService.php            # Official API integration
│   ├── AI/
│   │   ├── InsightGeneratorService.php   # Generate business insights
│   │   └── TodoGeneratorService.php      # Generate actionable todos
│   └── Analytics/
│       ├── ClientRelationshipAnalyzer.php
│       └── PortfolioPerformanceAnalyzer.php
└── Jobs/
    ├── SyncYouTubeDataJob.php
    ├── SyncInstagramDataJob.php
    ├── GenerateAITodosJob.php
    ├── WeeklyAIAnalysisJob.php
    └── GenerateWeeklyReportJob.php

database/
└── migrations/
    ├── *_create_users_table.php
    ├── *_create_platforms_table.php
    ├── *_create_metrics_table.php
    ├── *_create_content_items_table.php
    ├── *_create_leads_table.php
    ├── *_create_projects_table.php
    ├── *_create_portfolio_items_table.php
    ├── *_create_client_relationships_table.php
    ├── *_create_todos_table.php
    ├── *_create_ai_insights_table.php
    ├── *_create_competitors_table.php
    └── (15+ total migrations)

resources/
├── views/
│   ├── dashboard.blade.php           # Business health dashboard
│   ├── portfolio/
│   │   ├── index.blade.php          # Portfolio grid with ROI
│   │   └── show.blade.php           # Single portfolio item performance
│   ├── leads/
│   │   ├── index.blade.php          # Lead kanban board
│   │   └── create.blade.php         # Lead form with attribution
│   ├── todos/
│   │   └── index.blade.php          # Combined user + AI todos
│   └── layouts/
│       └── app.blade.php            # Main layout with dark mode
├── css/
│   └── app.css                       # Tailwind CSS
└── js/
    └── app.js                        # Alpine.js components

config/
├── instagram-scraper.php             # Instagram scraper config
└── services.php                      # API keys configuration
```

## Development Workflow

### Adding a New Feature

1. **Create migration**: `sail artisan make:migration create_feature_table`
2. **Create model**: `sail artisan make:model Feature -m`
3. **Define relationships** in model
4. **Create service** in `app/Services/` if business logic is complex
5. **Create controller**: `sail artisan make:controller FeatureController`
6. **Add routes** in `routes/web.php`
7. **Create Blade views** in `resources/views/`
8. **Run migration**: `sail artisan migrate`
9. **Test**: `sail test`

### Adding a New Background Job

1. **Create job**: `sail artisan make:job JobName`
2. **Implement** in `app/Jobs/JobName.php`
3. **Schedule** in `app/Console/Kernel.php` if recurring
4. **Test manually**: `sail artisan queue:work` (in one terminal) and dispatch job in another
5. **Monitor**: Check `failed_jobs` table for errors

### Adding a New AI Insight Type

1. **Add enum value** to `ai_insights.insight_type` column
2. **Update** `InsightGeneratorService::buildBusinessOutcomePrompt()`
3. **Add prompt guidance** for the new insight type
4. **Test** with real data
5. **Verify actionability**: Does it tell user what to DO?

## Testing Strategy

- **Feature tests**: For controller actions, data flows
- **Unit tests**: For service methods, calculations
- **Integration tests**: For external APIs (YouTube, AI)
- **Browser tests**: For critical user flows (if using Dusk)

Focus testing on:
1. Attribution logic (lead → content → portfolio)
2. ROI calculations
3. AI insight generation quality
4. Data sync reliability

## Common Pitfalls to Avoid

1. **Don't chase vanity metrics**: Followers and likes don't matter unless they drive leads
2. **Don't break attribution chains**: Always link leads → content → portfolio
3. **Don't enable Instagram scraper by default**: It's risky and will break
4. **Don't make AI insights vague**: "Engagement is up" is useless. "Post BTS content - it generates 3x more leads" is actionable.
5. **Don't skip rate limiting**: YouTube API has quotas, Instagram will ban you
6. **Don't forget to encrypt**: Platform credentials must be encrypted in DB

## Performance Considerations

- **Cache aggressively**: Dashboard metrics, portfolio performance
- **Lazy load charts**: Don't load all visualizations upfront
- **Queue heavy operations**: AI analysis, competitor syncing
- **Index properly**: All foreign keys, `recorded_at` timestamps, `status` enums
- **Paginate everything**: Content items, leads, insights

## Security Notes

- **Encrypt platform credentials**: Use Laravel's `encrypted` cast
- **Validate all external data**: Instagram CSVs, YouTube API responses
- **Rate limit API routes**: Prevent abuse
- **Sanitize user input**: Especially in AI prompts
- **Never log sensitive data**: API keys, passwords, tokens

## Deployment Checklist

- [ ] Set `APP_ENV=production` and `APP_DEBUG=false`
- [ ] Generate production `APP_KEY`
- [ ] Configure Supabase connection with SSL
- [ ] Set up Redis for queue and cache
- [ ] Configure queue worker (Supervisor or systemd)
- [ ] Set up cron for `schedule:run` every minute
- [ ] Configure email (for reports)
- [ ] Set up backup strategy for database
- [ ] Enable HTTPS
- [ ] Cache config: `php artisan optimize`
- [ ] Build assets: `npm run build`

## Key Routes Structure

```
/ - Dashboard (business health)
/portfolio - Portfolio items with ROI
/portfolio/{id} - Single portfolio item performance
/leads - Lead kanban board
/leads/create - New lead with attribution
/projects - Project list
/clients - Client relationship dashboard
/todos - Combined user + AI todos
/insights - AI insights feed
/content - All content across platforms
/competitors - Competitor tracking
/positioning - Positioning analysis
/reports - Generated reports
/settings - Platform credentials, preferences
```

## Additional Resources

- Full specification: See `SELF_MARKETING_TOOL_SPEC.md` for complete requirements
- Laravel docs: https://laravel.com/docs/12.x
- YouTube Data API: https://developers.google.com/youtube/v3
- Supabase docs: https://supabase.com/docs
