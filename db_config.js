require('dotenv').config();

module.exports = {
  host: process.env.DB_HOST || 'localhost',
  user: process.env.DB_USER || 'root',
  password: process.env.DB_PASS || 'Polina2002',
  database: process.env.DB_NAME || 'fashion_store',
  waitForConnections: true,
  connectionLimit: 10,
  queueLimit: 0
};