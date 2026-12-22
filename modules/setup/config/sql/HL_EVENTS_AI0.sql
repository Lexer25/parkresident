SET SQL DIALECT 3;

SET NAMES WIN1251;

SET TERM ^ ;

/* Trigger: HL_EVENTS_AI0 */
CREATE TRIGGER HL_EVENTS_AI0 FOR HL_EVENTS
INACTIVE AFTER INSERT POSITION 0
AS
    declare variable id_event integer;
    declare variable id_ctrl integer;
    declare variable id_reader integer;
    declare variable id_server integer;
    declare variable id_db integer = 1;

begin
    --определяю id_ctrl и door
    select d.id_ctrl, d.id_reader, d2.id_server from hl_param hlp
        join device d on d.id_dev=hlp.id_dev
        join device d2 on d2.id_ctrl=d.id_ctrl and d2.id_reader is null
        where hlp.id = new.id_gate
        into :id_ctrl, :id_reader, :id_server;

  /* передача событий в основной журнал СКУД */
  if(new.event_code in (6, 11, 14, 15, 16, 17, 18, 50)) then
    begin

     select id_event
        from DEVICEEVENTS_INSERT(:id_db,50,:id_ctrl,:id_reader,new.grz,'now',null,null,null,null, new.id, :id_server)
    into :id_event;
    end

    if(new.event_code in (46, 65)) then
    begin
      select id_event
        from DEVICEEVENTS_INSERT(:id_db,46,:id_ctrl,:id_reader,new.grz,'now',null,null,null,null,  new.id, :id_server)
    into :id_event;
    end


    if(new.event_code in (81)) then
    begin
      select id_event
        from DEVICEEVENTS_INSERT(:id_db,81,:id_ctrl,:id_reader,new.grz,'now',null,null,null,null,  new.id, :id_server)
    into :id_event;
    end


    if(new.event_code in (3,4,5,22)) then
    begin
      select id_event
        from DEVICEEVENTS_INSERT(:id_db,51,:id_ctrl,:id_reader,null,new.event_time,null,null,null,null,  new.id, :id_server)
    into :id_event;
    end


end
^

SET TERM ; ^

commit;

/* Trigger descriptions */

Update Rdb$Triggers set Rdb$Description =
'Вставка событий из локального журнала событий парковки в общий журнал событий СКУД'
where Rdb$Trigger_Name='HL_EVENTS_AI0';

commit;
