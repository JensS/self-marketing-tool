# Self Marketing Analysis Tool

A Laravel-based business intelligence platform designed for creative professionals, freelancers, and advertising directors. Unlike typical social media dashboards focused on vanity metrics, this tool ruthlessly focuses on **business outcomes**: which marketing efforts generate actual paid work.

## Philosophy

**"Turn visibility into revenue"** - Every feature answers: "Does this help book more projects?"

Track the metrics that matter:
- Which Instagram posts lead to inquiries?
- Which portfolio pieces close deals?
- What's your client lifetime value?
- Which platforms drive actual revenue?

## Features

### 📊 Analytics Dashboard
- Multi-platform metrics visualization with Chart.js
- Support for Instagram, YouTube, LinkedIn, TikTok, Matomo, Google Analytics
- Custom date range filtering
- Interactive charts with real-time data

### 🔌 Platform Integrations
- **Instagram**: CSV upload from Instagram Insights (100% safe, ToS-compliant)
- **Matomo**: On-demand sync via API (visits, pageviews, bounce rate, etc.)
- **Google Analytics**: Placeholder for future implementation
- **YouTube**: Placeholder for YouTube Data API v3
- Encrypted credential storage in database

### 📈 Business Intelligence
- Portfolio performance tracking with ROI calculation
- Lead management with attribution to source platform/content
- Client relationship tracking and lifetime value
- Project management linked to leads
- Content performance analysis

### 🤖 AI-Powered Insights (Placeholder)
- OpenAI/Anthropic Claude integration ready
- AI-generated business insights framework
- Automated todo generation system
- Positioning analysis engine

### 🎯 Competitive Intelligence (Placeholder)
- Competitor tracking framework
- Performance comparison tools
- Content strategy analysis

## Tech Stack

- **Backend**: Laravel 12.x (PHP 8.3+)
- **Database**: PostgreSQL 16
- **Frontend**: Blade templates + Alpine.js + Tailwind CSS
- **Charts**: Chart.js 4.4.0
- **Queue**: Redis
- **Development**: Docker via Laravel Sail
- **Authentication**: Session-based with bcrypt

## Installation

### Prerequisites

- Docker Desktop installed and running
- Git
- At least 4GB RAM available for Docker

### Setup Steps

1. **Clone the repository**
   ```bash
   git clone https://github.com/JensS/self-marketing-tool.git
   cd self-marketing-tool
   ```

2. **Copy environment file**
   ```bash
   cp .env.example .env
   ```

3. **Install dependencies and start Docker**
   ```bash
   # Install Composer dependencies
   docker run --rm \
       -u "$(id -u):$(id -g)" \
       -v "$(pwd):/var/www/html" \
       -w /var/www/html \
       laravelsail/php83-composer:latest \
       composer install --ignore-platform-reqs

   # Start Laravel Sail
   ./vendor/bin/sail up -d
   ```

4. **Generate application key**
   ```bash
   ./vendor/bin/sail artisan key:generate
   ```

5. **Run database migrations**
   ```bash
   ./vendor/bin/sail artisan migrate
   ```

6. **Seed default user**
   ```bash
   ./vendor/bin/sail artisan db:seed --class=UserSeeder
   ```

7. **Install and build frontend assets**
   ```bash
   ./vendor/bin/sail npm install
   ./vendor/bin/sail npm run build
   ```

8. **Access the application**
   - Open http://localhost:8000
   - Login with:
     - Email: `admin@selfmarketingtool.local`
     - Password: `password`

## Usage

### Connect Your First Platform

1. Navigate to **Platforms** in the sidebar
2. Click **Add Platform**
3. Choose a platform type:
   - **Instagram**: Select "CSV" method for safe data import
   - **Matomo**: Provide URL, Site ID, and Auth Token
   - **Website**: Add your portfolio URL
4. Save credentials (encrypted automatically)

### Import Instagram Data

1. Export CSV files from Instagram Insights:
   - Go to Instagram Professional Dashboard
   - Navigate to Insights > Accounts Reached
   - Click "Export Data" and select CSV format
   - Download metrics: Reach, Interactions, Follows, Views, Link Clicks
2. In the app, click **Upload CSV** on your Instagram platform
3. Drag and drop multiple CSV files at once
4. Metrics are imported and visualized immediately

### Sync Matomo Analytics

1. Add Matomo as a platform with your credentials:
   - Matomo URL (e.g., `https://analytics.yoursite.com`)
   - Site ID (found in Matomo > Settings > Websites)
   - Auth Token (generate in Matomo > Personal > Security)
2. Click **Sync Now** to fetch last 30 days of data
3. View metrics in the **Analytics** dashboard

### View Analytics

1. Navigate to **Analytics** in the sidebar
2. Select a platform from the dropdown
3. Adjust date range as needed
4. View charts for:
   - Reach, Engagement, Profile Views
   - Visits, Pageviews, Unique Visitors (Matomo)
   - Bounce Rate, Avg. Time on Site (Matomo)

## Development

### Useful Commands

```bash
# Start the development environment
./vendor/bin/sail up -d

# Run migrations
./vendor/bin/sail artisan migrate

# Run queue worker (for background jobs)
./vendor/bin/sail artisan queue:work

# Run frontend dev server with hot reload
./vendor/bin/sail npm run dev

# Clear all caches
./vendor/bin/sail artisan optimize:clear

# Run tests
./vendor/bin/sail test

# Stop the environment
./vendor/bin/sail down
```

### Database Access

- **Connection**: `localhost:54320` (from host machine)
- **User**: `sail`
- **Password**: `password`
- **Database**: `self_marketing_tool`

## Architecture

### Database Schema

**15+ Core Tables** organized around four pillars:

1. **Platform Connections**
   - `platforms`, `metrics`, `content_items`, `content_metrics`
   - Stores encrypted credentials for all platform integrations

2. **Business Intelligence**
   - `leads`, `projects`, `client_relationships`
   - Full lead tracking with attribution to source platform/content

3. **Portfolio Performance**
   - `portfolio_items`, `portfolio_item_metrics`
   - Track which portfolio pieces generate inquiries and projects

4. **AI & Automation**
   - `ai_insights`, `todos`, `user_positioning`
   - Framework for AI-generated insights (requires API keys)

### Service Layer

Services organized in `app/Services/` by domain:

- **Matomo/**: Matomo API integration
- **Instagram/**: CSV import + optional scraper
- **YouTube/**: YouTube Data API v3 integration (placeholder)
- **AI/**: OpenAI/Anthropic integration (placeholder)
- **Analytics/**: Business metric calculations

### Key Design Patterns

- **Attribution is Everything**: Every lead tracks platform → content → portfolio
- **Business Outcomes Over Vanity**: Focus on metrics that drive revenue
- **Safe Instagram Strategy**: CSV upload (primary), optional scraper (risky)

## Configuration

### Environment Variables

See `.env.example` for full configuration options. Key variables:

- `APP_URL`: Your application URL
- `DB_*`: PostgreSQL connection (defaults work with Sail)
- `REDIS_*`: Redis configuration (defaults work with Sail)
- `OPENAI_API_KEY` or `ANTHROPIC_API_KEY`: For AI features
- `MAIL_*`: Email configuration for reports

**Note**: Platform credentials (Instagram, YouTube, Matomo, etc.) are managed through the web UI at `/platforms`, not via environment variables.

## Security

- All platform credentials are encrypted in the database
- HTTPS recommended for production
- CSRF protection enabled on all forms
- SQL injection protection via Eloquent ORM
- XSS protection via Blade templating

## Roadmap

### Implemented ✅
- Platform management system
- Instagram CSV import
- Matomo API integration
- Analytics dashboard with Chart.js
- Multi-platform metrics storage

### In Progress 🚧
- Portfolio item tracking
- Lead management system
- Client relationship tracking

### Planned 📋
- YouTube Data API integration
- Google Analytics integration
- LinkedIn API integration
- AI insights generation (OpenAI/Claude)
- Automated weekly reports
- Competitor tracking
- ROI calculations
- Export functionality

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## License

This project is open-source software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Acknowledgments

- Built with [Laravel 12](https://laravel.com)
- Charts powered by [Chart.js](https://www.chartjs.org)
- UI styled with [Tailwind CSS](https://tailwindcss.com)
- Interactive components with [Alpine.js](https://alpinejs.dev)

## Support

For issues, questions, or contributions, please open an issue on GitHub.

---

**Note**: This is a work in progress. Some features are placeholders for future implementation (marked in the codebase with TODO comments).
