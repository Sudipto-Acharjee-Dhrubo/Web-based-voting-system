-- ============================================
-- UPDATE VOTES TABLE FOR YES/NO VOTING
-- Run this in phpMyAdmin to fix the foreign key issue
-- ============================================

USE voting_system;

-- Step 1: Drop the foreign key constraint for candidate_id
ALTER TABLE votes DROP FOREIGN KEY votes_ibfk_2;

-- Step 2: Make candidate_id nullable (allow NULL values)
ALTER TABLE votes MODIFY candidate_id INT NULL;

-- Step 3: Add vote_choice column for YES/NO voting
ALTER TABLE votes ADD COLUMN vote_choice ENUM('yes', 'no') DEFAULT NULL AFTER candidate_id;

-- Step 4: Add index for vote_choice
ALTER TABLE votes ADD INDEX idx_vote_choice (vote_choice);

-- Step 5: Re-add foreign key with ON DELETE SET NULL (instead of CASCADE)
ALTER TABLE votes ADD CONSTRAINT votes_ibfk_2 
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE SET NULL;

-- ============================================
-- VERIFICATION: Check if changes were applied
-- ============================================
DESCRIBE votes;

-- You should see:
-- - candidate_id: INT, NULL: YES
-- - vote_choice: ENUM('yes','no'), NULL: YES

-- ============================================
-- DONE! Now your YES/NO voting will work
-- ============================================