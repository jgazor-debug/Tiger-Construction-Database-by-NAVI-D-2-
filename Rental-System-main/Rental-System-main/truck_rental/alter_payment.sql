-- Add payment_status column to RENTALS table
BEGIN
  EXECUTE IMMEDIATE 'ALTER TABLE rentals ADD (payment_status VARCHAR2(20) DEFAULT ''Not Yet Paid'')';
EXCEPTION
  WHEN OTHERS THEN
    IF SQLCODE = -1430 THEN NULL; -- column already exists
    ELSE RAISE;
    END IF;
END;
/

-- Add payment_status column to TRANSACTION_HISTORY table
BEGIN
  EXECUTE IMMEDIATE 'ALTER TABLE transaction_history ADD (payment_status VARCHAR2(20))';
EXCEPTION
  WHEN OTHERS THEN
    IF SQLCODE = -1430 THEN NULL; -- column already exists
    ELSE RAISE;
    END IF;
END;
/

COMMIT;

SELECT 'DONE - payment_status columns added!' AS status FROM dual;

EXIT;
