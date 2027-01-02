<?php
declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

/** Original project reference catalogs only, no users or role assignments. */
final class SynergyspaceReferenceDataSeeder extends AbstractSeed
{
    public function run(): void
    {
        $this->execute(<<<'SQL'
INSERT INTO roles (role_name, description)
VALUES
    ('user', 'Standard authenticated user'),
    ('admin', 'Platform administrator')
ON DUPLICATE KEY UPDATE role_name = VALUES(role_name);
SQL
        );
        $this->execute(<<<'SQL'
INSERT INTO skills (skill_name, description) VALUES
('PHP', 'Backend web development using PHP'),
('MySQL', 'Relational database design and SQL'),
('JavaScript', 'Frontend and interactive web development'),
('HTML and CSS', 'Web page structure and styling'),
('UI/UX Design', 'User interface and user experience design'),
('Graphic Design', 'Visual and graphic content creation'),
('Digital Marketing', 'Online advertising and marketing'),
('Project Management', 'Planning and managing projects')
ON DUPLICATE KEY UPDATE skill_name = VALUES(skill_name);
SQL
        );
        $this->execute(<<<'SQL'
INSERT INTO interests (interest_name, description) VALUES
('Web Development', 'Building websites and web applications'),
('Mobile Applications', 'Developing mobile software'),
('Startups', 'Entrepreneurship and new businesses'),
('Artificial Intelligence', 'AI and machine learning'),
('Education', 'Educational projects and technology'),
('E-commerce', 'Online shops and digital commerce'),
('Graphic Design', 'Creative and visual design'),
('Business Networking', 'Professional relationships and collaboration')
ON DUPLICATE KEY UPDATE interest_name = VALUES(interest_name);
SQL
        );
        $this->execute(<<<'SQL'
INSERT INTO amenities (amenity_name, description) VALUES
('Wi-Fi', 'Wireless internet access'),
('Meeting room', 'Shared meeting room'),
('Printer', 'Printer access'),
('Parking', 'Parking availability'),
('Kitchen', 'Kitchen or refreshment area'),
('Air conditioning', 'Air conditioning available')
ON DUPLICATE KEY UPDATE amenity_name = VALUES(amenity_name);
SQL
        );
    }
}
