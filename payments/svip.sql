-- Membership expires at 00:00 Vietnam time on expires_on (exclusive).
-- Purchases are recorded in the existing Coin ledger and orders.
CREATE TABLE IF NOT EXISTS web_svip_accounts (
    account_id INT NOT NULL PRIMARY KEY,
    expires_on DATE NOT NULL,
    last_order_id BIGINT UNSIGNED DEFAULT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The unique account/day key covers both game tabs, reconnects and renewals.
CREATE TABLE IF NOT EXISTS web_svip_daily_claims (
    account_id INT NOT NULL,
    claim_day DATE NOT NULL,
    player_id BIGINT NOT NULL,
    rewards_json LONGTEXT NOT NULL,
    applied_at DATETIME NOT NULL,
    PRIMARY KEY (account_id, claim_day),
    INDEX svip_player_claims (player_id, claim_day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
