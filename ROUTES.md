# Application Routes Documentation

This document describes all the routes available in the Self Marketing Tool.

## Authentication Routes (Public)

| Method | URI | Action | Name |
|--------|-----|--------|------|
| GET | `/login` | Show login form | `login` |
| POST | `/login` | Process login | - |
| POST | `/logout` | Logout user | `logout` |

## Authenticated Routes

All routes below require authentication via the `check.password` middleware.

### Dashboard
| Method | URI | Action | Name | Description |
|--------|-----|--------|------|-------------|
| GET | `/` | DashboardController@index | `dashboard` | Business health overview with metrics |

### Portfolio Management
| Method | URI | Action | Name | Description |
|--------|-----|--------|------|-------------|
| GET | `/portfolio` | PortfolioController@index | `portfolio.index` | List all portfolio items |
| GET | `/portfolio/create` | PortfolioController@create | `portfolio.create` | Show create form |
| POST | `/portfolio` | PortfolioController@store | `portfolio.store` | Save new portfolio item |
| GET | `/portfolio/{id}` | PortfolioController@show | `portfolio.show` | View portfolio item with ROI |
| GET | `/portfolio/{id}/edit` | PortfolioController@edit | `portfolio.edit` | Show edit form |
| PATCH | `/portfolio/{id}` | PortfolioController@update | `portfolio.update` | Update portfolio item |
| DELETE | `/portfolio/{id}` | PortfolioController@destroy | `portfolio.destroy` | Delete portfolio item |

### Lead Management
| Method | URI | Action | Name | Description |
|--------|-----|--------|------|-------------|
| GET | `/leads` | LeadController@index | `leads.index` | Kanban board view |
| GET | `/leads/create` | LeadController@create | `leads.create` | Create with attribution |
| POST | `/leads` | LeadController@store | `leads.store` | Save new lead |
| GET | `/leads/{id}` | LeadController@show | `leads.show` | View lead details |
| GET | `/leads/{id}/edit` | LeadController@edit | `leads.edit` | Edit lead |
| PATCH | `/leads/{id}` | LeadController@update | `leads.update` | Update lead |
| DELETE | `/leads/{id}` | LeadController@destroy | `leads.destroy` | Delete lead |
| PATCH | `/leads/{id}/status` | LeadController@updateStatus | `leads.update-status` | Quick status update for kanban |

### Project Management
| Method | URI | Action | Name | Description |
|--------|-----|--------|------|-------------|
| GET | `/projects` | ProjectController@index | `projects.index` | List all projects |
| GET | `/projects/create` | ProjectController@create | `projects.create` | Create project form |
| POST | `/projects` | ProjectController@store | `projects.store` | Save project |
| GET | `/projects/{id}` | ProjectController@show | `projects.show` | View project |
| GET | `/projects/{id}/edit` | ProjectController@edit | `projects.edit` | Edit project |
| PATCH | `/projects/{id}` | ProjectController@update | `projects.update` | Update project |
| DELETE | `/projects/{id}` | ProjectController@destroy | `projects.destroy` | Delete project |

### Client Relationship Management
| Method | URI | Action | Name | Description |
|--------|-----|--------|------|-------------|
| GET | `/clients` | ClientController@index | `clients.index` | LTV dashboard |
| GET | `/clients/create` | ClientController@create | `clients.create` | Create client |
| POST | `/clients` | ClientController@store | `clients.store` | Save client |
| GET | `/clients/{id}` | ClientController@show | `clients.show` | View client history |
| GET | `/clients/{id}/edit` | ClientController@edit | `clients.edit` | Edit client |
| PATCH | `/clients/{id}` | ClientController@update | `clients.update` | Update client |

### Todo Management
| Method | URI | Action | Name | Description |
|--------|-----|--------|------|-------------|
| GET | `/todos` | TodoController@index | `todos.index` | List user + AI todos |
| POST | `/todos` | TodoController@store | `todos.store` | Create user todo |
| PATCH | `/todos/{id}` | TodoController@update | `todos.update` | Update todo |
| DELETE | `/todos/{id}` | TodoController@destroy | `todos.destroy` | Delete todo |
| POST | `/todos/{id}/complete` | TodoController@complete | `todos.complete` | Mark as completed |
| POST | `/todos/{id}/dismiss` | TodoController@dismiss | `todos.dismiss` | Dismiss with reason |

### AI Insights
| Method | URI | Action | Name | Description |
|--------|-----|--------|------|-------------|
| GET | `/insights` | InsightController@index | `insights.index` | List AI insights with filters |
| GET | `/insights/{id}` | InsightController@show | `insights.show` | View insight detail |
| POST | `/insights/{id}/read` | InsightController@markRead | `insights.read` | Mark as read |
| DELETE | `/insights/{id}` | InsightController@dismiss | `insights.dismiss` | Dismiss insight |
| POST | `/insights/generate` | InsightController@generate | `insights.generate` | Manually trigger generation |

### Content Management
| Method | URI | Action | Name | Description |
|--------|-----|--------|------|-------------|
| GET | `/content` | ContentController@index | `content.index` | All content across platforms |
| GET | `/content/{id}` | ContentController@show | `content.show` | View content performance |

### Competitor Tracking
| Method | URI | Action | Name | Description |
|--------|-----|--------|------|-------------|
| GET | `/competitors` | CompetitorController@index | `competitors.index` | List competitors |
| GET | `/competitors/create` | CompetitorController@create | `competitors.create` | Add competitor |
| POST | `/competitors` | CompetitorController@store | `competitors.store` | Save competitor |
| GET | `/competitors/{id}` | CompetitorController@show | `competitors.show` | View competitor analysis |
| DELETE | `/competitors/{id}` | CompetitorController@destroy | `competitors.destroy` | Delete competitor |

### Reports
| Method | URI | Action | Name | Description |
|--------|-----|--------|------|-------------|
| GET | `/reports` | ReportController@index | `reports.index` | List generated reports |
| GET | `/reports/{id}` | ReportController@show | `reports.show` | View report |
| POST | `/reports/generate` | ReportController@generate | `reports.generate` | Generate custom report |

### Platform Connections
| Method | URI | Action | Name | Description |
|--------|-----|--------|------|-------------|
| GET | `/platforms` | PlatformController@index | `platforms.index` | List connected platforms |
| GET | `/platforms/create` | PlatformController@create | `platforms.create` | Connect new platform |
| POST | `/platforms` | PlatformController@store | `platforms.store` | Save platform (encrypted) |
| GET | `/platforms/{id}/edit` | PlatformController@edit | `platforms.edit` | Edit platform |
| PATCH | `/platforms/{id}` | PlatformController@update | `platforms.update` | Update platform |
| DELETE | `/platforms/{id}` | PlatformController@destroy | `platforms.destroy` | Disconnect platform |
| POST | `/platforms/{id}/sync` | PlatformController@sync | `platforms.sync` | Manually trigger sync |

### Settings
| Method | URI | Action | Name | Description |
|--------|-----|--------|------|-------------|
| GET | `/settings` | SettingsController@index | `settings.index` | User settings |
| PATCH | `/settings` | SettingsController@update | `settings.update` | Update settings |

## Route Summary

- **Total Routes**: 71 routes
- **Authentication Routes**: 3 routes
- **Resource Routes**: 5 complete resource controllers (Portfolio, Leads, Projects, Clients, Competitors)
- **Custom Routes**: 26 custom action routes
- **Middleware**: All authenticated routes protected by `check.password` middleware

## Key Features

### Attribution Tracking
The Lead creation and editing routes include full attribution tracking:
- Source platform (Instagram, YouTube, etc.)
- Source content item (which post/video)
- Source portfolio item (which portfolio piece)

### Business Intelligence
Dashboard route provides:
- Leads this month with trends
- Conversion rate tracking
- Pipeline value calculation
- Marketing efficiency per platform
- Latest AI insights
- Portfolio performance overview
- Client relationship health

### RESTful Design
All major entities (Portfolio, Leads, Projects, Clients, Competitors) follow RESTful conventions with standard CRUD operations.

### Quick Actions
Special routes for common actions:
- `leads.update-status` - Quick status change for kanban board
- `todos.complete` - One-click todo completion
- `todos.dismiss` - Dismiss AI todos with reasoning
- `insights.read` - Mark insights as read
- `platforms.sync` - Manual platform data sync
