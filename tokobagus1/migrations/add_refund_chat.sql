-- Tabel chat untuk refund
CREATE TABLE IF NOT EXISTS refund_chat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    refund_id INT NOT NULL,
    user_id INT NOT NULL,
    role ENUM('pelanggan', 'admin') NOT NULL,
    pesan TEXT NOT NULL,
    tgl TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX(refund_id),
    INDEX(user_id)
);