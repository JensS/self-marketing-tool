@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto" x-data="platformForm()">
    <div class="mb-6">
        <a href="{{ route('platforms.index') }}" class="text-blue-400 hover:text-blue-300 text-sm flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Platforms
        </a>
    </div>

    <div class="bg-gray-800 rounded-lg shadow-lg p-8">
        <h1 class="text-3xl font-bold text-white mb-2">Connect Platform</h1>
        <p class="text-gray-400 mb-8">Connect a marketing platform to track performance</p>

        <form method="POST" action="{{ route('platforms.store') }}">
            @csrf

            <div class="space-y-6">
                <!-- Platform Type -->
                <div>
                    <label for="type" class="block text-sm font-medium text-gray-300 mb-2">
                        Platform Type <span class="text-red-400">*</span>
                    </label>
                    <select name="type" id="type" required x-model="platformType"
                        class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">Select a platform</option>
                        <option value="instagram">Instagram</option>
                        <option value="youtube">YouTube</option>
                        <option value="linkedin">LinkedIn</option>
                        <option value="tiktok">TikTok</option>
                        <option value="website">Website (Portfolio)</option>
                        <option value="google_analytics">Google Analytics</option>
                        <option value="matomo">Matomo</option>
                        <option value="newsletter">Newsletter</option>
                        <option value="crm">CRM</option>
                        <option value="other">Other</option>
                    </select>
                    @error('type')
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Platform Name -->
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-300 mb-2">
                        Platform Name <span class="text-red-400">*</span>
                    </label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required
                        class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="e.g., My Instagram Business Account">
                    <p class="mt-1 text-sm text-gray-400">A friendly name to identify this connection</p>
                    @error('name')
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Instagram Sync Method Selection -->
                <div class="border-t border-gray-700 pt-6" x-show="platformType === 'instagram'">
                    <h3 class="text-lg font-semibold text-white mb-2">Instagram Sync Method</h3>
                    <p class="text-sm text-gray-400 mb-4">Choose how you want to sync your Instagram data</p>

                    <div class="space-y-4 mb-6" x-data="{ instagramMethod: 'csv' }">
                        <!-- CSV Method (Recommended) -->
                        <label class="flex items-start p-4 border-2 rounded-lg cursor-pointer transition-colors"
                            :class="instagramMethod === 'csv' ? 'border-green-500 bg-green-900/20' : 'border-gray-600 bg-gray-700/30'">
                            <input type="radio" name="sync_method" value="csv" x-model="instagramMethod" class="mt-1 mr-3">
                            <div class="flex-1">
                                <div class="flex items-center">
                                    <span class="font-semibold text-white">CSV Upload</span>
                                    <span class="ml-2 px-2 py-0.5 text-xs font-medium bg-green-900 text-green-200 rounded">Recommended</span>
                                </div>
                                <p class="text-sm text-gray-300 mt-1">Upload CSV files from Instagram Insights. 100% safe, fully compliant with Instagram ToS.</p>
                                <p class="text-xs text-gray-400 mt-1">✓ Zero ban risk • ✓ Official data • ✓ Easy to use</p>
                            </div>
                        </label>

                        <!-- Scraping Method (Risky) -->
                        <label class="flex items-start p-4 border-2 rounded-lg cursor-pointer transition-colors"
                            :class="instagramMethod === 'scraping' ? 'border-red-500 bg-red-900/20' : 'border-gray-600 bg-gray-700/30'">
                            <input type="radio" name="sync_method" value="scraping" x-model="instagramMethod" class="mt-1 mr-3">
                            <div class="flex-1">
                                <div class="flex items-center">
                                    <span class="font-semibold text-white">Automated Scraping</span>
                                    <span class="ml-2 px-2 py-0.5 text-xs font-medium bg-red-900 text-red-200 rounded">Risky</span>
                                </div>
                                <p class="text-sm text-gray-300 mt-1">Automated data collection via scraping. Requires expensive proxies and risks account ban.</p>
                                <p class="text-xs text-red-400 mt-1">⚠️ Account ban risk • ⚠️ Violates Instagram ToS • ⚠️ Requires $50-200/month in proxies</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Dynamic Credentials Section -->
                <div class="border-t border-gray-700 pt-6" x-show="platformType !== '' && platformType !== 'instagram'">
                    <h3 class="text-lg font-semibold text-white mb-2">Connection Details</h3>
                    <p class="text-sm text-gray-400 mb-6" x-text="getCredentialsHelp()"></p>

                    <!-- Hidden field for non-Instagram platforms - they use API method -->
                    <input type="hidden" name="sync_method" value="api">

                    <!-- YouTube Fields -->
                    <template x-if="platformType === 'youtube'">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">API Key <span class="text-red-400">*</span></label>
                                <input type="text" name="credentials[api_key]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="AIza...">
                                <p class="mt-1 text-xs text-gray-400">Get from <a href="https://console.cloud.google.com" target="_blank" class="text-blue-400 hover:text-blue-300">Google Cloud Console</a></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Channel ID <span class="text-red-400">*</span></label>
                                <input type="text" name="credentials[channel_id]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="UC...">
                                <p class="mt-1 text-xs text-gray-400">Found in your YouTube Studio URL</p>
                            </div>
                        </div>
                    </template>

                    <!-- LinkedIn Fields -->
                    <template x-if="platformType === 'linkedin'">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Access Token <span class="text-red-400">*</span></label>
                                <input type="text" name="credentials[access_token]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="LinkedIn OAuth access token">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Profile URL</label>
                                <input type="url" name="credentials[profile_url]"
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="https://www.linkedin.com/in/yourprofile">
                            </div>
                        </div>
                    </template>

                    <!-- TikTok Fields -->
                    <template x-if="platformType === 'tiktok'">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Username <span class="text-red-400">*</span></label>
                                <input type="text" name="credentials[username]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="@yourtiktok">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Access Token (Optional)</label>
                                <input type="text" name="credentials[access_token]"
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="TikTok API access token">
                            </div>
                        </div>
                    </template>

                    <!-- Website (Portfolio) Fields -->
                    <template x-if="platformType === 'website'">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Website URL <span class="text-red-400">*</span></label>
                                <input type="url" name="credentials[website_url]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="https://yourwebsite.com">
                                <p class="mt-1 text-xs text-gray-400">This website will be used as a data source for portfolio projects</p>
                            </div>
                        </div>
                    </template>

                    <!-- Google Analytics Fields -->
                    <template x-if="platformType === 'google_analytics'">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Property ID <span class="text-red-400">*</span></label>
                                <input type="text" name="credentials[property_id]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="G-XXXXXXXXXX or UA-XXXXXXXXX">
                                <p class="mt-1 text-xs text-gray-400">Found in Google Analytics Admin settings</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">API Key <span class="text-red-400">*</span></label>
                                <input type="text" name="credentials[api_key]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="Google Analytics API key">
                                <p class="mt-1 text-xs text-gray-400">Get from <a href="https://console.cloud.google.com" target="_blank" class="text-blue-400 hover:text-blue-300">Google Cloud Console</a></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Website URL</label>
                                <input type="url" name="credentials[website_url]"
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="https://yourwebsite.com">
                            </div>
                        </div>
                    </template>

                    <!-- Matomo Fields -->
                    <template x-if="platformType === 'matomo'">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Matomo URL <span class="text-red-400">*</span></label>
                                <input type="url" name="credentials[matomo_url]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="https://your-matomo-instance.com">
                                <p class="mt-1 text-xs text-gray-400">Your Matomo installation URL</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Site ID <span class="text-red-400">*</span></label>
                                <input type="text" name="credentials[site_id]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="1">
                                <p class="mt-1 text-xs text-gray-400">Found in Matomo > Settings > Websites</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Auth Token <span class="text-red-400">*</span></label>
                                <input type="text" name="credentials[auth_token]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="Matomo API auth token">
                                <p class="mt-1 text-xs text-gray-400">Generate from Matomo > Personal > Security > Auth tokens</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Website URL</label>
                                <input type="url" name="credentials[website_url]"
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="https://yourwebsite.com">
                            </div>
                        </div>
                    </template>

                    <!-- Newsletter Fields -->
                    <template x-if="platformType === 'newsletter'">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Service Provider <span class="text-red-400">*</span></label>
                                <select name="credentials[provider]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select provider</option>
                                    <option value="mailchimp">Mailchimp</option>
                                    <option value="substack">Substack</option>
                                    <option value="convertkit">ConvertKit</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">API Key <span class="text-red-400">*</span></label>
                                <input type="text" name="credentials[api_key]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="API key from your newsletter service">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">List/Audience ID</label>
                                <input type="text" name="credentials[list_id]"
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="Newsletter list or audience ID">
                            </div>
                        </div>
                    </template>

                    <!-- CRM Fields -->
                    <template x-if="platformType === 'crm'">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">CRM System <span class="text-red-400">*</span></label>
                                <select name="credentials[provider]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select CRM</option>
                                    <option value="hubspot">HubSpot</option>
                                    <option value="salesforce">Salesforce</option>
                                    <option value="pipedrive">Pipedrive</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">API Key <span class="text-red-400">*</span></label>
                                <input type="text" name="credentials[api_key]" required
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="CRM API key">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">API Endpoint (if custom)</label>
                                <input type="url" name="credentials[api_endpoint]"
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="https://api.yourcrm.com">
                            </div>
                        </div>
                    </template>

                    <!-- Other Platform Fields -->
                    <template x-if="platformType === 'other'">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">API Key / Access Token</label>
                                <input type="text" name="credentials[api_key]"
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="API credentials">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">API Endpoint</label>
                                <input type="url" name="credentials[api_endpoint]"
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="https://api.platform.com">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Additional Info</label>
                                <textarea name="credentials[notes]" rows="3"
                                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="Any additional configuration details"></textarea>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex items-center justify-end space-x-4 mt-8 pt-6 border-t border-gray-700">
                <a href="{{ route('platforms.index') }}" class="px-6 py-2 text-gray-300 hover:text-white transition-colors">Cancel</a>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-gray-800">
                    Connect Platform
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function platformForm() {
    return {
        platformType: '',
        getCredentialsHelp() {
            const help = {
                instagram: 'Your credentials are encrypted and stored securely. For automated sync, add your Instagram Graph API access token.',
                youtube: 'Get your YouTube Data API v3 credentials from Google Cloud Console. Free tier includes 10,000 quota units per day.',
                linkedin: 'Use LinkedIn OAuth to get an access token for API access.',
                tiktok: 'Add your TikTok username. For API access, get credentials from TikTok for Developers.',
                website: 'Add your website URL. This will be used as a data source for portfolio projects.',
                google_analytics: 'Connect Google Analytics to track website performance metrics and visitor data.',
                matomo: 'Connect your Matomo (formerly Piwik) instance to track website analytics data.',
                newsletter: 'Connect your email newsletter service to track subscriber growth and engagement.',
                crm: 'Connect your CRM to track leads and customer relationships.',
                other: 'Add credentials for your custom platform integration.'
            };
            return help[this.platformType] || 'Select a platform type to see relevant credential fields.';
        }
    }
}
</script>
@endsection
