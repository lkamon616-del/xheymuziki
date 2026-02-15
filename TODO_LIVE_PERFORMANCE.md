# Live Performance System - Implementation TODO

## Phase 1: Database Setup ✅ COMPLETED
- [x] 1.1 Create database tables in xheymusic database
  - [x] live_performances - Store performance details
  - [x] live_views - Track viewer payments
  - [x] live_likes - Track likes
  - [x] live_comments - Store comments
  - [x] live_payments - Track all payments

## Phase 2: PHP Backend APIs ✅ COMPLETED
- [x] 2.1 Create payment configuration file
  - [x] live/config.php - PayPal & Stripe SDK configuration
  
- [x] 2.2 Create API endpoints
  - [x] live/api.php - All API endpoints in one file
    - get_performances
    - create_performance
    - start_performance
    - join_performance
    - like/unlike
    - comment
    - get_comments
    - get_viewers
    - end_performance
    - get_earnings

## Phase 3: Frontend Pages ✅ COMPLETED
- [x] 3.1 Create live folder structure
- [x] 3.2 live/index.html - Main page showing available performances
- [x] 3.3 live/performer.html - Performer dashboard
- [x] 3.4 live/viewer.html - Viewer page
- [x] 3.5 live/style.css - Common CSS

## Phase 4: Live Streaming Integration ⚠️ PARTIALLY COMPLETE
- [x] 4.1 Integrate Agora SDK for video streaming (placeholder code added)
- [x] 4.2 Implement WebRTC for real-time video (placeholder code added)
- [x] 4.3 Camera selection (device camera / external camera) - Implemented in performer.html
- [ ] 4.4 Real-time likes and comments - Needs WebSocket implementation for true real-time

## Phase 5: Update Navigation ✅ COMPLETED
- [x] 5.1 Add live link to home.php navigation

## Payment Flow:
- Performer pays $45 to start → 100% to website (platform fee)
- Viewer pays $8 to watch → 20% ($1.60) to website, 80% ($6.40) to performer

## Configuration Required:
1. Update live/config.php with:
   - PayPal Client ID and Secret
   - Stripe Publishable and Secret Keys
   - Agora App ID

2. Install PayPal SDK:
   composer require paypal/rest-api-sdk-php

3. Install Stripe SDK:
   composer require stripe/stripe-php
