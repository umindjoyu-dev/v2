<?php
/**
 * Golden Gate V2 - Task & Project Architecture Manager
 * Language Environment: English Code / Explanations: Arabic
 */

class TaskManager {
    private $db;

    public function __construct($database_connection) {
        $this->db = $database_connection;
    }

    /**
     * Fetch complete project tree including tasks and their subtasks
     * @param int $project_id
     * @return array
     */
    public function getProjectDashboardData(int $project_id): array {
        $data = [
            'project' => null,
            'tasks' => []
        ];

        // 1. Fetch Project Core Details
        $projectStmt = $this->db->prepare("SELECT * FROM `projects` WHERE `id` = ?");
        $projectStmt->execute([$project_id]);
        $data['project'] = $projectStmt->fetch(PDO::FETCH_ASSOC);

        if (!$data['project']) {
            return [];
        }

        // 2. Fetch Tasks linked to this project with assigned user names
        $taskStmt = $this->db->prepare("
            SELECT t.*, u.full_name as assigned_to 
            FROM `tasks` t
            JOIN `users` u ON t.user_id = u.id
            WHERE t.project_id = ?
            ORDER BY t.created_at DESC
        ");
        $taskStmt->execute([$project_id]);
        $tasks = $taskStmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Fetch Subtasks for each specific task dynamically
        foreach ($tasks as $task) {
            $subtaskStmt = $this->db->prepare("SELECT * FROM `subtasks` WHERE `task_id` = ? ORDER BY `id` ASC");
            $subtaskStmt->execute([$task['id']]);
            $task['subtasks'] = $subtaskStmt->fetchAll(PDO::FETCH_ASSOC);
            
            $data['tasks'][] = $task;
        }

        return $data;
    }

    /**
     * Insert a new main task into the pipeline
     */
    public function createMainTask(int $project_id, int $user_id, string $title, string $description, string $priority, ?string $due_date): bool {
        $sql = "INSERT INTO `tasks` (`project_id`, `user_id`, `title`, `description`, `status`, `priority`, `due_date`) 
                VALUES (?, ?, ?, ?, 'pending', ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$project_id, $user_id, $title, $description, $priority, $due_date]);
    }

    /**
     * Insert a critical subtask linked to a parent task
     */
    public function createSubtask(int $task_id, string $title): bool {
        $sql = "INSERT INTO `subtasks` (`task_id`, `title`, `is_completed`) VALUES (?, ?, 0)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$task_id, $title]);
    }

    /**
     * Update Subtask status toggling between 0 and 1
     */
    public function toggleSubtaskStatus(int $subtask_id, int $is_completed): bool {
        $sql = "UPDATE `subtasks` SET `is_completed` = ? WHERE `id` = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$is_completed, $subtask_id]);
    }
}